<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DistrictController extends Controller
{
    /**
     * Daftar district
     *
     * Untuk semua user yang login. Mengembalikan district per halaman (10 data), diurutkan berdasarkan code.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index(): AnonymousResourceCollection
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    /**
     * Daftar district berdasarkan city
     *
     * Untuk semua user yang login. Mengembalikan daftar district dalam satu city per halaman (10 data), diurutkan berdasarkan code.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byCity(City $city): AnonymousResourceCollection
    {
        return DistrictResource::collection($city->districts()->orderBy('code')->paginate(10));
    }

    /**
     * Tambah district
     *
     * Untuk admin dan operator. Kode district harus unik.
     */
    public function store(DistrictRequest $request): JsonResponse
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district))->response()->setStatusCode(201);
    }

    /**
     * Detail district
     *
     * Untuk semua user yang login. Mengembalikan detail district beserta data induk city.
     */
    public function show(District $district): DistrictResource
    {
        $district->load('city');

        return new DistrictResource($district);
    }

    /**
     * Ubah district
     *
     * Untuk admin dan operator. PUT wajib mengirim semua field, PATCH boleh sebagian.
     */
    public function update(DistrictRequest $request, District $district): DistrictResource
    {
        $district->update($request->validated());

        return new DistrictResource($district);
    }

    /**
     * Hapus district
     *
     * Untuk admin dan operator. Data tidak benar-benar dihapus (soft delete).
     */
    public function destroy(District $district): Response
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan district
     *
     * Hanya untuk admin. Memulihkan district yang sudah di-soft-delete apabila city induk masih aktif.
     */
    #[ScrambleResponse(404, 'Data district terhapus tidak ditemukan', type: 'array{message: string}')]
    #[ScrambleResponse(409, 'City induk sedang terhapus', type: 'array{message: string}')]
    public function restore(int $id): DistrictResource
    {
        $district = District::onlyTrashed()->findOrFail($id);

        abort_if(! $district->city()->exists(), 409, 'City is deleted.');

        $district->restore();

        return new DistrictResource($district);
    }
}
