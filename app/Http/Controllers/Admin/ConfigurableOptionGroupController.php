<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigurableOptionGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConfigurableOptionGroupController extends Controller
{
    public function index()
    {
        $groups = ConfigurableOptionGroup::with(['options.values'])
            ->withCount('products')
            ->latest()
            ->paginate(10);

        return view('admin.configurable-option-groups.index', compact('groups'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($validated): void {
            $group = ConfigurableOptionGroup::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $this->replaceOptions($group, $validated['options']);
        });

        return back()->with('status', 'Configurable option group created successfully.');
    }

    public function update(Request $request, ConfigurableOptionGroup $configurableOptionGroup)
    {
        $validated = $this->validated($request);

        DB::transaction(function () use ($configurableOptionGroup, $validated): void {
            $configurableOptionGroup->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $this->replaceOptions($configurableOptionGroup, $validated['options']);
        });

        return back()->with('status', 'Configurable option group updated successfully.');
    }

    public function destroy(ConfigurableOptionGroup $configurableOptionGroup)
    {
        $configurableOptionGroup->delete();

        return back()->with('status', 'Configurable option group deleted successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'options' => ['required', 'array', 'min:1'],
            'options.*.name' => ['required', 'string', 'max:255'],
            'options.*.type' => ['required', 'in:dropdown,radio'],
            'options.*.values' => ['required', 'array', 'min:1'],
            'options.*.values.*.name' => ['required', 'string', 'max:255'],
            'options.*.values.*.pricing_monthly' => ['nullable', 'numeric', 'min:0'],
            'options.*.values.*.pricing_annually' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function replaceOptions(ConfigurableOptionGroup $group, array $options): void
    {
        $group->options()->delete();

        foreach (array_values($options) as $optionIndex => $optionData) {
            $option = $group->options()->create([
                'name' => $optionData['name'],
                'type' => $optionData['type'],
                'order' => $optionIndex,
            ]);

            foreach (array_values($optionData['values']) as $valueIndex => $valueData) {
                $option->values()->create([
                    'name' => $valueData['name'],
                    'pricing_monthly' => $valueData['pricing_monthly'] ?? 0,
                    'pricing_annually' => $valueData['pricing_annually'] ?? 0,
                    'order' => $valueIndex,
                ]);
            }
        }
    }
}
