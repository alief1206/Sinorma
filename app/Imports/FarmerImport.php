<?php

namespace App\Imports;

use App\Models\Farmer;
use App\Models\District;
use App\Models\Subdistrict;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class FarmerImport implements ToCollection, WithChunkReading, ShouldQueue
{
    protected $farmersToInsert = [];
    protected $farmersToUpdate = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }

            // PENCOCOKAN INDEKS EXCEL BARU (Berbasis 0)
            $districtName    = ucwords(strtolower($row[0])); // Kolom A: Kecamatan
            $subdistrictName = ucwords(strtolower($row[1])); // Kolom B: Desa
            $farmerGroup     = ucwords(strtolower($row[2])); // Kolom C: Kelompoktani
            $name            = ucwords(strtolower($row[3])); // Kolom D: Nama Petani
            $nik             = preg_replace('/\D/', '', $row[4]); // Kolom E: NIK
            $desil           = !empty($row[5]) ? (int)$row[5] : null; // Kolom F: DESIL
            $address         = $row[6]; // Kolom G: Alamat
            $subsektor       = !empty($row[7]) ? ucwords(strtolower($row[7])) : null; // Kolom H: Subsektor
            
            // Konversi koma desimal Indonesia (,) ke titik (.) sebelum masuk database numeric
            $rawLandArea     = str_replace(',', '.', $row[8]); // Kolom I: Luas Ha
            $landArea        = is_numeric($rawLandArea) ? (float)$rawLandArea : 0.00;

            $komoditasMt1    = !empty($row[9]) ? ucwords(strtolower($row[9])) : null;  // Kolom J: MT1
            $komoditasMt2    = !empty($row[10]) ? ucwords(strtolower($row[10])) : null; // Kolom K: MT2
            $komoditasMt3    = !empty($row[11]) ? ucwords(strtolower($row[11])) : null; // Kolom L: MT3

            $data = [
                'district'      => $districtName,
                'subdistrict'   => $subdistrictName,
                'farmer_group'  => $farmerGroup,
                'nik'           => $nik,
                'name'          => $name,
                'desil'         => $desil,
                'address'       => $address,
                'subsektor'     => $subsektor,
                'land_area'     => $landArea,
                'komoditas_mt1' => $komoditasMt1,
                'komoditas_mt2' => $komoditasMt2,
                'komoditas_mt3' => $komoditasMt3,
            ];

            $validator = Validator::make($data, [
                'district'      => 'required|string',
                'subdistrict'   => 'required|string',
                'farmer_group'  => 'required|string',
                'nik'           => 'required|digits:16',
                'name'          => 'required|string',
                'desil'         => 'nullable|integer',
                'address'       => 'required|string',
                'subsektor'     => 'nullable|string',
                'land_area'     => 'required|numeric',
                'komoditas_mt1' => 'nullable|string',
                'komoditas_mt2' => 'nullable|string',
                'komoditas_mt3' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                continue;
            }

            $district = District::firstOrCreate(['name' => $districtName]);
            $subdistrict = Subdistrict::firstOrCreate([
                'id_district' => $district->id,
                'name'        => $subdistrictName
            ]);

            $existingFarmerInBatch = collect($this->farmersToInsert)->firstWhere('nik', $nik);
            $farmerInDB = Farmer::where('nik', $nik)->first();

            if ($existingFarmerInBatch) {
                // Jika NIK ganda di dalam file Excel, luas lahannya diakumulasikan
                $key = collect($this->farmersToInsert)->search(function($item) use ($nik) {
                    return $item['nik'] === $nik;
                });
                if ($key !== false) {
                    $this->farmersToInsert[$key]['land_area'] += $landArea;
                }
            } elseif ($farmerInDB) {
                // Jika sudah ada di DB, update akumulasi luas dan field barunya
                $farmerInDB->land_area     += $landArea;
                $farmerInDB->desil          = $desil;
                $farmerInDB->address        = $address;
                $farmerInDB->subsektor      = $subsektor;
                $farmerInDB->farmer_group   = $farmerGroup;
                $farmerInDB->komoditas_mt1  = $komoditasMt1;
                $farmerInDB->komoditas_mt2  = $komoditasMt2;
                $farmerInDB->komoditas_mt3  = $komoditasMt3;
                $this->farmersToUpdate[]    = $farmerInDB;
            } else {
                // Jika petani baru, masukkan beserta seluruh atribut terbarunya
                $this->farmersToInsert[] = [
                    'id_subdistrict' => $subdistrict->id,
                    'name'           => $name,
                    'nik'            => $nik,
                    'land_area'      => $landArea,
                    'desil'          => $desil,
                    'address'        => $address,
                    'subsektor'      => $subsektor,
                    'farmer_group'   => $farmerGroup,
                    'komoditas_mt1'  => $komoditasMt1,
                    'komoditas_mt2'  => $komoditasMt2,
                    'komoditas_mt3'  => $komoditasMt3,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ];
            }

            if (count($this->farmersToInsert) >= 1000) {
                $this->bulkInsert();
            }
            if (count($this->farmersToUpdate) >= 1000) {
                $this->bulkUpdate();
            }
        }

        if (!empty($this->farmersToInsert)) {
            $this->bulkInsert();
        }
        if (!empty($this->farmersToUpdate)) {
            $this->bulkUpdate();
        }
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    protected function bulkInsert()
    {
        Farmer::insert($this->farmersToInsert);
        $this->farmersToInsert = [];
    }

    protected function bulkUpdate()
    {
        foreach ($this->farmersToUpdate as $farmer) {
            $farmer->save();
        }
        $this->farmersToUpdate = [];
    }
}