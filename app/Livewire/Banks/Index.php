<?php

namespace App\Livewire\Banks;

use App\Models\Bank;
use App\Services\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;
    
    public $activeFilter = 'all';
    public $search = '';
    public $perPage = 10;
    
    protected $queryString = [
        'search' => ['except' => '', 'as' => 'search'],
        'activeFilter' => ['except' => 'all', 'as' => 'filter'],
        'page' => ['except' => 1],
    ];
    
    #[Computed(cache: true)]
    public function stats()
    {
        return [
            'total'   => Bank::count(),
            'stopped' => Bank::where('is_active', false)->count(),
        ];
    }
    
    public function applyFilter($filter)
    {
        $this->activeFilter = $filter;
        $this->resetPage();
    }
    
    public function updatedSearch()
    {
        $this->resetPage();
    }
    
    public function mount(): void
    {
        abort_unless(Auth::user()?->type === 'superAdmin', 403);
    }

    public function toggleStatus($bankId)
    {
        abort_unless(Auth::user()?->type === 'superAdmin', 403);

        $bank = Bank::findOrFail($bankId);
        $bank->is_active = !$bank->is_active;
        $bank->save();
        Cache::forget('active_banks_list');
        unset($this->stats);

        ActivityLog::log(
            'update',
            'Bank',
            $bank->is_active ? "تم تفعيل الحساب البنكي {$bank->name}" : "تم إيقاف الحساب البنكي {$bank->name}",
            $bank->id
        );
    }
    
    #[Computed]
    public function banks()
    {
        return Bank::query()
            ->withCount('steps')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('method_key', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->activeFilter === 'stopped', fn($q) => $q->where('is_active', false))
            ->orderBy('created_at', 'desc')
            ->paginate($this->perPage);
    }
    
    public function render()
    {
        return view('livewire.banks.index');
    }
}