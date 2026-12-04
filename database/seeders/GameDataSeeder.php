<?php

namespace Database\Seeders;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Seeder;

class GameDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::role('admin')->firstOrFail();

        $deck = Deck::firstOrCreate(
            ['name' => 'Classic Playing Cards', 'created_by' => $admin->id],
            ['category' => 'Standard', 'difficulty' => 'normal', 'is_active' => true]
        );

        $cards = [
            1 => ['Heart Ace', 'game/images/Cards/Hearts/Heart Ace Card.png'],
            2 => ['Spades King', 'game/images/Cards/Spades/Spades King Card.png'],
            3 => ['Diamond Queen', 'game/images/Cards/Diamonds/Diamond Queen Card.png'],
            4 => ['Clubs Jack', 'game/images/Cards/Clubs/Clubs Jack Card.png'],
            5 => ['Diamond Ace', 'game/images/Cards/Diamonds/Diamond Ace Card.png'],
            6 => ['Diamond Jack', 'game/images/Cards/Diamonds/Diamond Jack Card.png'],
            7 => ['Diamond King', 'game/images/Cards/Diamonds/Diamond King Card.png'],
            8 => ['Diamond Ten', 'game/images/Cards/Diamonds/Diamond of 10 Card.png'],
            9 => ['Clubs Ace', 'game/images/Cards/Clubs/Clubs Ace Card.png'],
            10 => ['Clubs King', 'game/images/Cards/Clubs/Clubs King Card.png'],
            11 => ['Clubs Queen', 'game/images/Cards/Clubs/Clubs Queen Card.png'],
            12 => ['Clubs Ten', 'game/images/Cards/Clubs/Clubs of 10 Card.png'],
        ];

        foreach ($cards as $pairId => [$label, $imagePath]) {
            $deck->cards()->firstOrCreate(
                ['pair_id' => $pairId],
                ['label' => $label, 'image_path' => $imagePath]
            );
        }
    }
}
