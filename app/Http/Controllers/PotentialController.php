<?php

namespace App\Http\Controllers;

use App\Models\Potential;
use App\Models\VillageStatistic;
use App\Support\MapData;
use Illuminate\View\View;

class PotentialController extends Controller
{
    /**
     * Angka pendukung tiap sektor, diambil dari Data Desa (kategori, indikator, satuan tampil).
     * Bila admin mengganti nama indikator, angka cukup tidak ditampilkan; halaman tetap aman.
     */
    private const SECTOR_FACTS = [
        'pertanian' => [['Penggunaan Lahan', 'Persawahan', 'ha sawah'], ['Mata Pencaharian Pokok', 'Petani', 'petani']],
        'kerajinan' => [['Mata Pencaharian Pokok', 'Pengrajin', 'pengrajin']],
        'wisata' => [['Penggunaan Lahan', 'Taman', 'ha taman desa']],
    ];

    public function index(): View
    {
        $items = Potential::published()->orderByDesc('is_featured')->orderBy('name')->get();
        $categories = collect(Potential::CATEGORIES)->only($items->pluck('category')->unique()->all());

        return view('public.potentials.index', [
            'items' => $items,
            'featured' => $items->where('is_featured', true)->take(4)->values(),
            'categories' => $categories,
            'facts' => $this->sectorFacts(array_keys($categories->all())),
            'markers' => MapData::potentials(),
        ]);
    }

    /** @return array{sectors: array<string, list<string>>, year: ?int} */
    private function sectorFacts(array $categories): array
    {
        $sectors = [];
        $years = [];
        foreach (array_intersect_key(self::SECTOR_FACTS, array_flip($categories)) as $sector => $wanted) {
            foreach ($wanted as [$category, $indicator, $unit]) {
                $row = VillageStatistic::published()->where('category', $category)->where('indicator', $indicator)->orderByDesc('year')->first();
                if ($row) {
                    $sectors[$sector][] = VillageStatistic::format($row->value).' '.$unit;
                    $years[] = $row->year;
                }
            }
        }

        return ['sectors' => $sectors, 'year' => $years ? max($years) : null];
    }

    public function show(string $slug): View
    {
        $item = Potential::published()->where('slug', $slug)->firstOrFail();

        return view('public.potentials.show', [
            'item' => $item,
            'related' => Potential::published()->where('category', $item->category)->whereKeyNot($item->id)->limit(3)->get(),
            'markers' => MapData::potentials(),
        ]);
    }
}
