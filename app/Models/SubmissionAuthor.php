<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionAuthor extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'submission_id',
        'publication_id',
        'user_id',
        'name',
        'given_name',
        'family_name',
        'preferred_public_name',
        'first_name',
        'last_name',
        'email',
        'affiliation',
        'country',
        'orcid',
        'url',
        'biography',
        'is_corresponding',
        'is_primary_contact',
        'include_in_browse',
        'user_group_id',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'sort_order' => 'integer',
        'is_corresponding' => 'boolean',
        'is_primary_contact' => 'boolean',
        'include_in_browse' => 'boolean',
    ];

    /**
     * Keep OJS 3.x canonical name columns (given_name / family_name) synchronized
     * with legacy columns (first_name / last_name / name) on every save.
     */
    protected static function booted(): void
    {
        static::saving(function (self $author): void {
            $givenDirty = $author->isDirty('given_name');
            $firstDirty = $author->isDirty('first_name');
            $familyDirty = $author->isDirty('family_name');
            $lastDirty = $author->isDirty('last_name');

            $given = match (true) {
                $givenDirty => trim((string) ($author->attributes['given_name'] ?? '')),
                $firstDirty => trim((string) ($author->attributes['first_name'] ?? '')),
                default => trim((string) (($author->attributes['given_name'] ?? '') ?: ($author->attributes['first_name'] ?? ''))),
            };

            $family = match (true) {
                $familyDirty => trim((string) ($author->attributes['family_name'] ?? '')),
                $lastDirty => trim((string) ($author->attributes['last_name'] ?? '')),
                default => trim((string) (($author->attributes['family_name'] ?? '') ?: ($author->attributes['last_name'] ?? ''))),
            };

            if ($given === '' && $family === '' && !empty($author->attributes['name'])) {
                $parts = preg_split('/\s+/u', trim((string) $author->attributes['name'])) ?: [];
                if (count($parts) >= 2) {
                    $family = (string) array_pop($parts);
                    $given = implode(' ', $parts);
                } elseif (count($parts) === 1) {
                    $given = $parts[0];
                }
            }

            if ($given !== '' || $givenDirty || $firstDirty) {
                $author->attributes['given_name'] = $given;
                $author->attributes['first_name'] = $given;
            }

            if ($family !== '' || $familyDirty || $lastDirty) {
                $author->attributes['family_name'] = $family;
                $author->attributes['last_name'] = $family;
            }

            $composed = trim("{$given} {$family}");
            if ($composed !== '' && (empty($author->attributes['name']) || $givenDirty || $firstDirty || $familyDirty || $lastDirty)) {
                $author->attributes['name'] = $composed;
            }
        });
    }

    // =====================================================
    // RELATIONSHIPS
    // =====================================================

    /**
     * Get the submission this author belongs to
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /**
     * Get the user account (if author is registered)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the publication this author belongs to
     */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    // =====================================================
    // SCOPES
    // =====================================================

    /**
     * Scope to get corresponding author
     */
    public function scopeCorresponding($query)
    {
        return $query->where('is_corresponding', true);
    }

    /**
     * Scope to order by position
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Ensure exactly one author per submission/publication is marked as primary contact.
     * Queries by BOTH submission_id and publication_id to cover all related authors.
     */
    public static function ensureSinglePrimaryAuthor(string $submissionId, ?string $publicationId = null): void
    {
        // Query by publication_id first (single source of truth), fallback to submission_id
        $authors = collect();
        if ($publicationId) {
            $authors = self::where('publication_id', $publicationId)
                ->orderBy('sort_order')->orderBy('created_at')->get();
        }
        if ($authors->isEmpty()) {
            $authors = self::where('submission_id', $submissionId)
                ->orderBy('sort_order')->orderBy('created_at')->get();
        }

        if ($authors->isEmpty()) {
            return;
        }

        $allIds = $authors->pluck('id')->toArray();
        $primaryAuthors = $authors->filter(fn($a) => $a->is_corresponding || $a->is_primary_contact);

        // Pick exactly one primary author
        $primary = null;
        if ($primaryAuthors->count() === 1) {
            $primary = $primaryAuthors->first();
        } else {
            // 0 or >1 primary: pick the first primary, or fallback to first author
            $primary = $primaryAuthors->first() ?? $authors->first();
        }

        // Set the chosen primary to true
        self::where('id', $primary->id)->update([
            'is_corresponding' => true,
            'is_primary_contact' => true,
        ]);

        // Reset ALL others to false (using individual IDs for accuracy)
        self::whereIn('id', $allIds)
            ->where('id', '!=', $primary->id)
            ->update([
                'is_corresponding' => false,
                'is_primary_contact' => false,
            ]);
    }

    // =====================================================
    // ACCESSORS
    // =====================================================

    /**
     * Get formatted ORCID URL
     */
    public function getOrcidUrlAttribute(): ?string
    {
        if (empty($this->orcid)) {
            return null;
        }

        // Remove any existing URL prefix to normalize
        $orcid = preg_replace('/^https?:\/\/orcid\.org\//', '', $this->orcid);

        return "https://orcid.org/{$orcid}";
    }

    /**
     * Get given_name with fallbacks to first_name or first word of name
     */
    public function getGivenNameAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }
        if (!empty($this->attributes['first_name'])) {
            return $this->attributes['first_name'];
        }
        if (!empty($this->attributes['name'])) {
            $parts = explode(' ', trim($this->attributes['name']), 2);
            return $parts[0] ?? null;
        }
        return null;
    }

    /**
     * Get family_name with fallbacks to last_name or remaining words of name
     */
    public function getFamilyNameAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }
        if (!empty($this->attributes['last_name'])) {
            return $this->attributes['last_name'];
        }
        if (!empty($this->attributes['name'])) {
            $parts = explode(' ', trim($this->attributes['name']), 2);
            return $parts[1] ?? null;
        }
        return null;
    }

    /**
     * Get first_name with fallbacks to given_name or first word of name
     */
    public function getFirstNameAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }
        if (!empty($this->attributes['given_name'])) {
            return $this->attributes['given_name'];
        }
        if (!empty($this->attributes['name'])) {
            $parts = explode(' ', trim($this->attributes['name']), 2);
            return $parts[0] ?? null;
        }
        return null;
    }

    /**
     * Get last_name with fallbacks to family_name or remaining words of name
     */
    public function getLastNameAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }
        if (!empty($this->attributes['family_name'])) {
            return $this->attributes['family_name'];
        }
        if (!empty($this->attributes['name'])) {
            $parts = explode(' ', trim($this->attributes['name']), 2);
            return $parts[1] ?? null;
        }
        return null;
    }

    /**
     * Canonical given name (prefers OJS 3.x given_name, falls back to legacy first_name).
     */
    public function getEffectiveGivenNameAttribute(): string
    {
        return trim((string) ($this->given_name ?: ($this->first_name ?? '')));
    }

    /**
     * Canonical family name (prefers OJS 3.x family_name, falls back to legacy last_name).
     */
    public function getEffectiveFamilyNameAttribute(): string
    {
        return trim((string) ($this->family_name ?: ($this->last_name ?? '')));
    }

    /**
     * Canonical full name across all citation, SEO, and export consumers.
     */
    public function getFullNameAttribute(): string
    {
        $composed = trim($this->effective_given_name . ' ' . $this->effective_family_name);
        if ($composed !== '') {
            return $composed;
        }

        return trim((string) ($this->preferred_public_name ?: ($this->name ?? '')));
    }

    /**
     * Get display name with affiliation
     */
    public function getDisplayNameAttribute(): string
    {
        $display = $this->full_name ?: (string) $this->name;

        if ($this->affiliation) {
            $display .= " ({$this->affiliation})";
        }

        return $display;
    }
}
