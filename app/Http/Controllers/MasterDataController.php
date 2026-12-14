<?php

namespace App\Http\Controllers;

use App\Services\OperationalOptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterDataController extends Controller
{
    public function home()
    {
        return redirect()->route('master.index', array_key_first(config('master_data')));
    }

    public function index(Request $request, string $type)
    {
        $cfg = $this->cfg($type);
        $model = $cfg['model'];
        $query = $model::query();
        $defaultOrder = in_array('sort_order', $cfg['fields'], true)
            ? 'sort_order'
            : (in_array('name', $cfg['fields'], true) ? 'name' : $cfg['fields'][0]);
        $hasActive = Schema::hasColumn((new $model)->getTable(), 'is_active');
        $sortable = [...$cfg['fields'], ...($hasActive ? ['is_active'] : [])];
        $sort = in_array($request->string('sort')->toString(), $sortable, true)
            ? $request->string('sort')->toString()
            : $defaultOrder;
        $direction = $request->string('direction')->lower()->toString() === 'desc' ? 'desc' : 'asc';
        $perPage = in_array($request->integer('per_page'), [10, 25, 50, 100], true)
            ? $request->integer('per_page')
            : 25;

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($nested) use ($cfg, $search) {
                foreach ($cfg['fields'] as $index => $field) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $nested->{$method}($field, 'like', '%'.$search.'%');
                }
            });
        }

        if ($hasActive && in_array($request->string('state')->toString(), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->string('state')->toString() === 'active');
        }

        if (! $request->filled('sort') && in_array('scope', $cfg['fields'], true)) {
            $query->orderBy('scope');
        }
        $query->orderBy($sort, $direction)->orderBy('id');

        return view('master_data.index', [
            'type' => $type,
            'cfg' => $cfg,
            'items' => $query->paginate($perPage)->withQueryString(),
            'hasActive' => $hasActive,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(string $type)
    {
        $cfg = $this->cfg($type);
        $model = $cfg['model'];

        return view('master_data.form', [
            'type' => $type,
            'cfg' => $cfg,
            'item' => new $model(['color' => '#3973A5', 'sort_order' => 10]),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $cfg = $this->cfg($type);
        $model = $cfg['model'];
        $model::create($this->data($request, $cfg));
        app(OperationalOptionService::class)->clearCache();

        return redirect()->route('master.index', $type)->with('success', $cfg['label'].' record created.');
    }

    public function edit(string $type, int $id)
    {
        $cfg = $this->cfg($type);

        return view('master_data.form', [
            'type' => $type,
            'cfg' => $cfg,
            'item' => $cfg['model']::findOrFail($id),
        ]);
    }

    public function update(Request $request, string $type, int $id)
    {
        $cfg = $this->cfg($type);
        $item = $cfg['model']::findOrFail($id);
        $data = $this->data($request, $cfg, $item);

        if ($item->is_system ?? false) {
            $data['code'] = $item->code;
            if (isset($item->scope)) {
                $data['scope'] = $item->scope;
            }
        }
        $item->update($data);
        app(OperationalOptionService::class)->clearCache();

        return redirect()->route('master.index', $type)->with('success', 'Record updated.');
    }

    public function destroy(string $type, int $id)
    {
        $cfg = $this->cfg($type);
        $item = $cfg['model']::findOrFail($id);

        if ($item->is_system ?? false) {
            throw ValidationException::withMessages([
                'record' => 'System-defined options cannot be deactivated because workflow automation depends on them.',
            ]);
        }

        if (Schema::hasColumn($item->getTable(), 'is_active')) {
            $item->update(['is_active' => false]);
        } else {
            $item->delete();
        }
        app(OperationalOptionService::class)->clearCache();

        return back()->with('success', 'Record deactivated.');
    }

    private function cfg(string $type): array
    {
        $cfg = config('master_data.'.$type);
        abort_unless($cfg, 404);

        return $cfg;
    }

    private function data(Request $request, array $cfg, $item = null): array
    {
        $model = new $cfg['model'];
        $rules = [];

        foreach (['code', 'scope'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => strtoupper(trim((string) $request->input($field)))]);
            }
        }
        if ($request->filled('color')) {
            $request->merge(['color' => strtoupper((string) $request->color)]);
        }

        foreach ($cfg['fields'] as $field) {
            $rules[$field] = [in_array($field, $cfg['required'], true) ? 'required' : 'nullable'];
            $rules[$field][] = $field === 'sort_order' ? 'integer' : 'string';
            $rules[$field][] = match ($field) {
                'address', 'notes' => 'max:5000',
                'sort_order' => 'min:0',
                default => 'max:255',
            };

            if ($field === 'email') {
                $rules[$field][] = 'email';
            }
            if ($field === 'color') {
                $rules[$field][] = 'regex:/^#[0-9A-Fa-f]{6}$/';
            }
            if ($field === 'scope') {
                $rules[$field][] = Rule::in(array_keys($cfg['options']['scope']));
            }
        }

        if (in_array('code', $cfg['fields'], true)) {
            $unique = Rule::unique($model->getTable(), 'code')->ignore($item?->id);
            if (in_array('scope', $cfg['fields'], true)) {
                $unique->where(fn ($query) => $query->where('scope', strtoupper((string) $request->scope)));
            }
            $rules['code'][] = $unique;
        }

        if (in_array('name', $cfg['fields'], true)
            && in_array($model->getTable(), ['consignees', 'consignors', 'shipping_lines', 'trucking_providers', 'banks', 'payment_methods'], true)) {
            $rules['name'][] = Rule::unique($model->getTable(), 'name')->ignore($item?->id);
        }

        $data = $request->validate($rules);
        foreach (['code', 'scope'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $data[$field] = strtoupper(trim($data[$field]));
            }
        }
        if (array_key_exists('color', $data)) {
            $data['color'] = strtoupper($data['color']);
        }
        if (Schema::hasColumn($model->getTable(), 'is_active') && ! $item) {
            $data['is_active'] = true;
        } elseif (Schema::hasColumn($model->getTable(), 'is_active') && ! ($item->is_system ?? false)) {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }
}
