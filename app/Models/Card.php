<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    use HasFactory;

    protected $fillable = ['deck_id', 'pair_id', 'image_path', 'label'];

    public function deck()
    {
        return $this->belongsTo(Deck::class);
    }
}