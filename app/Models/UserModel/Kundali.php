<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kundali extends Model
{
    use HasFactory;
    protected $table = 'kundalis';
    protected $fillable = [
        'name',
        'gender',
        'birthDate',
        'birthTime',
        'birthPlace',
        'createdBy',
        'modifiedBy',
        'latitude',
        'longitude',
        'timezone',
        'pdf_type',
        'match_type',
        'pdf_link',
        'forMatch'
    ];

    /**
     * Build newest-first Male+Female saved Kundali Matching pairs for a user.
     */
    public static function savedMatchPairsForUser(?int $userId): array
    {
        if (!$userId) {
            return [];
        }

        $rows = self::where('createdBy', $userId)
            ->where('forMatch', 1)
            ->orderBy('id')
            ->get();

        $pairs = [];
        $pendingMale = null;

        foreach ($rows as $row) {
            $gender = strtolower(trim((string) ($row->gender ?? '')));
            if ($gender === 'male') {
                $pendingMale = $row;
            } elseif ($gender === 'female' && $pendingMale !== null) {
                $pairs[] = [
                    'male' => $pendingMale,
                    'female' => $row,
                ];
                $pendingMale = null;
            }
        }

        return array_reverse($pairs);
    }
}
