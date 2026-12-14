<?php

namespace App\Http\Controllers;

use App\Models\Container;
use App\Services\ClosedJobGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContainerController extends Controller
{
    public function index(Request $request)
    {
        $query = Container::withCount('entries');
        if ($request->q) {
            $query->where('container_no', 'like', '%'.strtoupper($request->q).'%');
        }

        return view('containers.index', [
            'containers' => $query->orderBy('container_no')->paginate(30)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('containers.form', ['container' => new Container]);
    }

    public function store(Request $request)
    {
        Container::create($this->validateData($request));

        return redirect()->route('containers.index')->with('success', 'Container created.');
    }

    public function edit(Container $container)
    {
        return view('containers.form', compact('container'));
    }

    public function update(Request $request, Container $container)
    {
        $data = $this->validateData($request, $container);
        app(ClosedJobGuard::class)->assertContainerIdentityUnchanged($container, $data);
        $container->update($data);

        return redirect()->route('containers.index')->with('success', 'Container updated.');
    }

    public function destroy(Container $container)
    {
        abort_if($container->entries()->exists() || $container->deposits()->exists(), 422, 'Container is linked to an entry or deposit.');
        $container->delete();

        return back()->with('success', 'Container deleted.');
    }

    private function validateData(Request $request, ?Container $container = null): array
    {
        $request->merge([
            'container_no' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('container_no'))),
        ]);

        return $request->validate([
            'container_no' => ['required', 'string', 'max:30', Rule::unique('containers')->ignore($container?->id)],
            'size' => ['nullable', 'string', 'max:20'],
            'type' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
