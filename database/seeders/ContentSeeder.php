<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $channels = [];
        foreach (['Ekonomi & Bisnis', 'Politik', 'Nasional', 'Internasional', 'Teknologi', 'Olahraga', 'Opini'] as $i => $name) {
            $channels[] = Channel::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $i, 'is_default' => true]);
        }

        $authors = [];
        foreach (['Hendra Kusuma', 'Rian Suryadi', 'Siti Rahmawati', 'Tim Investigasi'] as $name) {
            $authors[] = Author::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'job_title' => 'Penulis KRONIKA']);
        }

        foreach (['Inflasi', 'Kebijakan Publik', 'Teknologi', 'Ekonomi'] as $name) {
            Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        for ($i = 1; $i <= 24; $i++) {
            $title = ['Membaca Perubahan Zaman dengan Jernih', 'Ekonomi Bergerak Menuju Keseimbangan Baru', 'Ruang Publik dan Masa Depan Kota'][$i % 3].' '.$i;
            Article::firstOrCreate(['slug' => Str::slug($title)], [
                'channel_id' => $channels[$i % count($channels)]->id,
                'author_id' => $authors[$i % count($authors)]->id,
                'title' => $title,
                'deck' => 'Laporan editorial KRONIKA yang mendalam dan berimbang.',
                'excerpt' => 'Ringkasan berita dan analisis terbaru untuk pembaca.',
                'body' => '<p>KRONIKA menyajikan laporan fiktif untuk kebutuhan prototype.</p><h2>Perubahan dan tantangan</h2><p>Data ini menjadi contoh isi artikel yang dapat dikembangkan.</p>',
                'body_text' => 'KRONIKA menyajikan laporan fiktif untuk kebutuhan prototype.',
                'read_minutes' => 3, 'status' => 'published', 'published_at' => now()->subHours($i),
                'is_featured' => $i === 1, 'is_editors_pick' => $i <= 3, 'is_breaking' => $i === 1,
                'is_opinion' => $i % 7 === 0, 'show_in_lensa' => $i <= 3, 'views_total' => 1000 - $i * 10,
            ]);
        }
    }
}
