<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CityController extends Controller
{
    /**
     * Daftar city
     *
     * Untuk semua user yang login. Mengembalikan city per halaman (10 data), diurutkan berdasarkan code.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index(): AnonymousResourceCollection
    {
        return CityResource::collection(City::orderBy('code')->paginate(10));
    }

    /**
     * Daftar city berdasarkan province
     *
     * Untuk semua user yang login. Mengembalikan daftar city dalam satu province per halaman (10 data), diurutkan berdasarkan code.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byProvince(Province $province): AnonymousResourceCollection
    {
        return CityResource::collection($province->cities()->orderBy('code')->paginate(10));
    }

    /**
     * Tambah city
     *
     * Untuk admin dan operator. Kode city harus unik.
     */
    public function store(CityRequest $request): JsonResponse
    {
        $city = City::create($request->validated());

        return (new CityResource($city))->response()->setStatusCode(201);
    }

    /**
     * Detail city
     *
     * Untuk semua user yang login. Mengembalikan detail city beserta data induk province.
     */
    public function show(City $city): CityResource
    {
        $city->load('province');

        return new CityResource($city);
    }

    /**
     * Ubah city
     *
     * Untuk admin dan operator. PUT wajib mengirim semua field, PATCH boleh sebagian.
     */
    public function update(CityRequest $request, City $city): CityResource
    {
        $city->update($request->validated());

        return new CityResource($city);
    }

    /**
     * Hapus city
     *
     * Untuk admin dan operator. Data tidak benar-benar dihapus (soft delete).
     * Ditolak dengan status 409 apabila city masih memiliki district.
     */
    #[ScrambleResponse(409, 'City masih memiliki district', type: 'array{message: string}')]
    public function destroy(City $city): Response
    {
        abort_if($city->districts()->exists(), 409, 'City still has districts.');

        $city->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan city
     *
     * Hanya untuk admin. Memulihkan city yang sudah di-soft-delete apabila province induk masih aktif.
     */
    #[ScrambleResponse(404, 'Data city terhapus tidak ditemukan', type: 'array{message: string}')]
    #[ScrambleResponse(409, 'Province induk sedang terhapus', type: 'array{message: string}')]
    public function restore(int $id): CityResource
    {
        $city = City::onlyTrashed()->findOrFail($id);

        abort_if(! $city->province()->exists(), 409, 'Province is deleted.');

        $city->restore();

        return new CityResource($city);
    }
}
