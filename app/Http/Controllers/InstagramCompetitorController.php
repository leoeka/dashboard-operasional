<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use App\Models\InstagramCompetitor;
use App\Services\Instagram\CompetitorResearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Riset kompetitor Instagram untuk satu brand. */
class InstagramCompetitorController extends Controller
{
    public const MAX_COMPETITORS = 10;

    public function index(InstagramBrand $brand)
    {
        if (!$brand->isConnected()) {
            return redirect()->route('instagram.brands.show', $brand)->with('error', 'Hubungkan akun Instagram brand ini dulu. Riset kompetitor memakai koneksi itu.');
        }

        $competitors = $brand->competitors()->get();

        return view('instagram.competitors', compact('brand', 'competitors'));
    }

    public function store(Request $request, InstagramBrand $brand, CompetitorResearch $research)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9._]+$/'],
        ], ['username.regex' => 'Username hanya boleh huruf, angka, titik, dan garis bawah.']);

        $username = strtolower(ltrim($data['username'], '@'));

        if ($username === strtolower((string) $brand->ig_connected_username)) {
            return back()->with('error', 'Itu akun brand sendiri. Lihat datanya di halaman Statistik.');
        }

        if ($brand->competitors()->count() >= self::MAX_COMPETITORS && !$brand->competitors()->where('username', $username)->exists()) {
            return back()->with('error', 'Maksimal ' . self::MAX_COMPETITORS . ' kompetitor per brand. Hapus salah satu dulu.');
        }

        $competitor = $brand->competitors()->firstOrCreate(['username' => $username]);

        return $this->load($brand, $competitor, $research, 'Kompetitor @' . $username . ' ditambahkan.');
    }

    public function refresh(InstagramBrand $brand, InstagramCompetitor $competitor, CompetitorResearch $research)
    {
        return $this->load($brand, $competitor, $research, 'Data @' . $competitor->username . ' diperbarui.');
    }

    public function destroy(InstagramBrand $brand, InstagramCompetitor $competitor)
    {
        $competitor->delete();

        return redirect()->route('instagram.competitors', $brand)->with('success', 'Kompetitor dihapus.');
    }

    public function analyze(InstagramBrand $brand, CompetitorResearch $research)
    {
        try {
            $research->analyze($brand);
        } catch (ProviderException $e) {
            Log::warning('Analisa kompetitor gagal.', $e->context() + ['brand_id' => $brand->id]);

            return redirect()->route('instagram.competitors', $brand)->with('error', $e->getMessage());
        }

        return redirect()->route('instagram.competitors', $brand)->with('success', 'Analisa kompetitor selesai.');
    }

    private function load(InstagramBrand $brand, InstagramCompetitor $competitor, CompetitorResearch $research, string $success)
    {
        $back = redirect()->route('instagram.competitors', $brand);

        try {
            $research->refresh($brand, $competitor);
        } catch (ProviderException $e) {
            Log::warning('Riset kompetitor gagal.', $e->context() + ['brand_id' => $brand->id, 'username' => $competitor->username]);

            return $back->with('error', $competitor->fresh()->fetch_error ?: $e->getMessage());
        }

        return $back->with('success', $success);
    }
}
