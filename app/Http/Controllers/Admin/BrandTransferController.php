<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\CatalogBrand;
use App\Services\CatalogRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BrandTransferController extends Controller
{
    public function export()
    {
        return response()->streamDownload(function () {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['name_en', 'name_ar', 'active'], ',', '"', '');
            foreach (CatalogBrand::lazyById() as $brand) {
                $names = array_map(static function ($value) {
                    return preg_match('/^[\s]*[=+@-]/u', $value) ? "'".$value : $value;
                }, [$brand->translations['en']['name'] ?? '', $brand->translations['ar']['name'] ?? '']);
                fputcsv($stream, [...$names, $brand->active ? 1 : 0], ',', '"', '');
            }
            fclose($stream);
        }, 'brands.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|extensions:csv,txt|max:512'], [], ['file' => __('catalog.csv_file')]);
        $stream = fopen($request->file('file')->getRealPath(), 'r');
        $entries = [];

        try {
            $header = fgetcsv($stream, 0, ',', '"', '');
            if ($header) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            if ($header !== ['name_en', 'name_ar', 'active']) {
                throw ValidationException::withMessages(['file' => __('catalog.csv_columns')]);
            }
            while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== 3 || count($entries) >= 500 || ! mb_check_encoding($row, 'UTF-8')) {
                    throw ValidationException::withMessages(['file' => __('catalog.csv_invalid')]);
                }
                $values = array_map(fn ($value) => trim((string) $value), $row);
                foreach ([0, 1] as $index) {
                    if (preg_match("/^'[\\s]*[=+@-]/u", $values[$index])) {
                        $values[$index] = substr($values[$index], 1);
                    }
                }
                $data = ['translations' => ['en' => ['name' => $values[0]], 'ar' => ['name' => $values[1] ?: null]], 'active' => $values[2]];
                $validator = Validator::make($data, [...CatalogRules::translationRules(true, 5000), 'active' => 'required|boolean'], [], CatalogRules::attributes());
                if ($validator->fails()) {
                    throw ValidationException::withMessages(['file' => __('catalog.csv_row_error', [
                        'row' => count($entries) + 2,
                        'message' => $validator->errors()->first(),
                    ])]);
                }
                $entries[] = $data;
            }
        } finally {
            fclose($stream);
        }
        if (! $entries) {
            throw ValidationException::withMessages(['file' => __('catalog.csv_invalid')]);
        }

        DB::transaction(function () use ($entries) {
            CatalogRules::lock();
            foreach ($entries as $data) {
                $brand = CatalogBrand::create($data);
                AdminAction::record('catalog.brands.created', $brand, $brand->catalogText('name'));
            }
        });

        return response()->noContent();
    }

    public function destroy(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:50', 'ids.*' => 'required|integer|distinct|min:1'], [], [
            'ids' => __('catalog.selection'), 'ids.*' => __('catalog.selection'),
        ]);
        DB::transaction(function () use ($data) {
            CatalogRules::lock();
            $brands = CatalogBrand::whereKey($data['ids'])->withExists('products')->get();
            if ($brands->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['ids' => __('catalog.relationship_missing')]);
            }
            if ($brands->contains('products_exists', true)) {
                throw ValidationException::withMessages(['ids' => __('catalog.brands_in_use')]);
            }
            foreach ($brands as $brand) {
                AdminAction::record('catalog.brands.deleted', $brand, $brand->catalogText('name'));
                $brand->delete();
            }
        });

        return response()->noContent();
    }
}
