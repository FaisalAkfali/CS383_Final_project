<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = ['instructor_id', 'player_id', 'deck_id', 'due_date', 'status'];

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function player()
    {
        return $this->belongsTo(User::class, 'player_id');
    }

    public function deck()
    {
        return $this->belongsTo(Deck::class);
    }
}