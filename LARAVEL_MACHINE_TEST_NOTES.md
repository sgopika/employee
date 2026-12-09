# Laravel Machine Test Notes: Priority 1 & 2

---

## Priority 1: Must master (SE and SSE)

### 1. Relationships

```php
// Department hasMany Employees  (Department.php)
public function employees()
{
    return $this->hasMany(Employee::class);
}

// Employee belongsTo Department  (Employee.php)
public function department()
{
    return $this->belongsTo(Department::class);
}

// Many-to-many: Employee <-> Project  (pivot table: employee_project)
public function projects()
{
    return $this->belongsToMany(Project::class)->withTimestamps();
}

// Save checkbox selections
$employee->projects()->sync($request->project_ids);
```

```bash
php artisan make:migration create_employee_project_table
```

Pivot migration:

```php
$table->id();
$table->foreignId('employee_id')->constrained()->cascadeOnDelete();
$table->foreignId('project_id')->constrained()->cascadeOnDelete();
$table->timestamps();
```

In the view:

```blade
{{ $employee->department->name ?? '-' }}
```

Dropdown in a form:

```blade
<select name="department_id" class="form-select">
    @foreach($departments as $d)
        <option value="{{ $d->id }}"
            @selected(old('department_id', $employee->department_id ?? '') == $d->id)>
            {{ $d->name }}
        </option>
    @endforeach
</select>
```

Checkboxes (many-to-many):

```blade
@foreach($projects as $p)
    <input type="checkbox" name="project_ids[]" value="{{ $p->id }}"
        @checked(in_array($p->id, old('project_ids', isset($employee) ? $employee->projects->pluck('id')->toArray() : [])))>
    {{ $p->name }}
@endforeach
```

---

### 2. Eager loading (avoids the N+1 problem; interviewers check this)

```php
Employee::with('department')->paginate(10);          // ✅ 2 queries
Employee::with(['department', 'projects'])->get();   // multiple relations
```

---

### 3. Approve/reject workflow (very common)

Migration:

```php
$table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
```

Route (admin group):

```php
Route::patch('leaves/{leave}/status', [LeaveController::class, 'updateStatus'])->name('leaves.status');
```

Controller:

```php
public function updateStatus(Request $request, Leave $leave)
{
    $request->validate(['status' => 'required|in:approved,rejected']);
    $leave->update(['status' => $request->status]);

    return back()->with('success', 'Status updated');
}
```

Buttons in the view (admin only):

```blade
@if(auth()->user()->role === 'admin' && $leave->status === 'pending')
    <form action="{{ route('leaves.status', $leave) }}" method="POST" class="d-inline">
        @csrf @method('PATCH')
        <button name="status" value="approved" class="btn btn-success btn-sm">Approve</button>
        <button name="status" value="rejected" class="btn btn-danger btn-sm">Reject</button>
    </form>
@endif
```

Status badge:

```blade
<span class="badge bg-{{ ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$leave->status] }}">
    {{ ucfirst($leave->status) }}
</span>
```

---

### 4. Date validation (leave applications)

```php
$request->validate([
    'leave_type' => 'required|in:Casual leave,Sick leave,Earned leave',
    'from_date'  => 'required|date|after_or_equal:today',
    'to_date'    => 'required|date|after_or_equal:from_date',
    'reason'     => 'required|string|max:1000',
]);
```

Number of days:

```php
$days = Carbon::parse($request->from_date)->diffInDays(Carbon::parse($request->to_date)) + 1;
```

---

### 5. Users see only their own data

```php
// User.php
public function leaves()
{
    return $this->hasMany(Leave::class);
}

// Controller (employee view)
$leaves = auth()->user()->leaves()->latest()->paginate(10);

// Create for the logged-in user (user_id is filled in automatically)
auth()->user()->leaves()->create($validated);
```

---

### 6. Dashboard counts

```php
$total    = Employee::count();
$pending  = Leave::where('status', 'pending')->count();
$approved = Leave::where('status', 'approved')->count();

$byDept = Employee::selectRaw('department_id, count(*) as total')
    ->groupBy('department_id')
    ->with('department')
    ->get();

return view('admin.dashboard', compact('total', 'pending', 'approved', 'byDept'));
```

Bootstrap card:

```blade
<div class="col-md-3">
    <div class="card text-bg-primary">
        <div class="card-body">
            <h6>Total Employees</h6>
            <h3>{{ $total }}</h3>
        </div>
    </div>
</div>
```

---

### 7. Soft deletes

```php
$table->softDeletes();          // migration

use SoftDeletes;                // model (Illuminate\Database\Eloquent\SoftDeletes)

Employee::onlyTrashed()->get(); // deleted records
Employee::withTrashed()->get(); // all records
$employee->restore();
$employee->forceDelete();       // permanent delete
```

---

### 8. Role-based buttons in a shared view (avoids 403)

```blade
@if(auth()->user()->role === 'employee')
    <a class="btn btn-primary" href="{{ route('addleave') }}">Add Leave</a>
@endif

@if(auth()->user()->role === 'admin')
    {{-- Approve / Reject buttons --}}
@endif
```

---

## Priority 2: Senior-level topics

### 1. Form Request (cleaner validation)

```bash
php artisan make:request StoreEmployeeRequest
```

```php
public function authorize(): bool
{
    return true;
}

public function rules(): array
{
    return [
        'name'  => 'required|string|max:255',
        'email' => 'required|email|unique:employees,email,' . $this->route('employee')?->id,
    ];
}
```

Controller:

```php
public function store(StoreEmployeeRequest $request)
{
    Employee::create($request->validated());
    return redirect()->route('employees.index')->with('success', 'Saved');
}
```

---

### 2. Policy (authorization)

```bash
php artisan make:policy LeavePolicy --model=Leave
```

```php
public function update(User $user, Leave $leave): bool
{
    return $user->id === $leave->user_id && $leave->status === 'pending';
}
```

Controller:

```php
use Illuminate\Support\Facades\Gate;

Gate::authorize('update', $leave);
// or $this->authorize('update', $leave);
//    (needs `use AuthorizesRequests;` in app/Http/Controllers/Controller.php)
```

View:

```blade
@can('update', $leave)
    <a href="{{ route('leaves.edit', $leave) }}">Edit</a>
@endcan
```

Simple Gate (no model), in `AppServiceProvider::boot()`:

```php
Gate::define('admin', fn (User $user) => $user->role === 'admin');
```

```blade
@can('admin') ... @endcan
```

---

### 3. Service class (shows architecture skill)

```php
// app/Services/LeaveService.php
namespace App\Services;

use App\Jobs\SendLeaveNotification;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    public function apply(User $user, array $data): Leave
    {
        return DB::transaction(function () use ($user, $data) {
            $leave = $user->leaves()->create($data);
            SendLeaveNotification::dispatch($leave);
            return $leave;
        });
    }
}
```

Controller (Laravel injects the service automatically):

```php
public function store(StoreLeaveRequest $request, LeaveService $service)
{
    $service->apply(auth()->user(), $request->validated());
    return redirect()->route('leaves.index')->with('success', 'Leave applied');
}
```

---

### 4. REST API with Sanctum

```bash
php artisan install:api                 # installs Sanctum + creates routes/api.php
php artisan make:controller Api/AuthController
php artisan make:controller Api/EmployeeController --api
php artisan make:resource EmployeeResource
```

Add `use HasApiTokens;` to the `User` model (`Laravel\Sanctum\HasApiTokens`).

`routes/api.php`:

```php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('employees', EmployeeController::class);
    Route::post('/logout', [AuthController::class, 'logout']);
});
```

AuthController:

```php
public function login(Request $request)
{
    $request->validate(['email' => 'required|email', 'password' => 'required']);

    if (!Auth::attempt($request->only('email', 'password'))) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    return response()->json([
        'token' => $request->user()->createToken('api')->plainTextToken,
    ]);
}

public function logout(Request $request)
{
    $request->user()->currentAccessToken()->delete();
    return response()->json(['message' => 'Logged out']);
}
```

EmployeeController (API):

```php
public function index()
{
    return EmployeeResource::collection(Employee::with('department')->paginate(10));
}

public function store(StoreEmployeeRequest $request)
{
    return new EmployeeResource(Employee::create($request->validated()));
}

public function show(Employee $employee)
{
    return new EmployeeResource($employee);
}

public function destroy(Employee $employee)
{
    $employee->delete();
    return response()->json(['message' => 'Deleted']);
}
```

EmployeeResource:

```php
public function toArray($request): array
{
    return [
        'id'         => $this->id,
        'name'       => $this->name,
        'email'      => $this->email,
        'department' => $this->department?->name,
    ];
}
```

Postman headers:

```
Authorization: Bearer <token>
Accept: application/json
```

---

### 5. AJAX (delete/status change without page reload)

In the layout `<head>` (already in the laravel/ui layout):

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
```

Table row and button:

```blade
<tr id="row-{{ $employee->id }}">
    ...
    <td><button class="btn btn-danger btn-sm" onclick="deleteEmployee({{ $employee->id }})">Delete</button></td>
</tr>
```

JavaScript:

```js
function deleteEmployee(id) {
    if (!confirm('Delete this employee?')) return;

    fetch(`/admin/employees/${id}`, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            'Accept': 'application/json',
        },
    })
        .then(r => r.json())
        .then(() => document.getElementById(`row-${id}`).remove());
}
```

Controller:

```php
public function destroy(Request $request, Employee $employee)
{
    $employee->delete();

    if ($request->expectsJson()) {
        return response()->json(['success' => true]);
    }
    return back()->with('success', 'Deleted');
}
```

---

### 6. Export CSV (no package needed)

```php
public function export()
{
    return response()->streamDownload(function () {
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Name', 'Email', 'Department']);

        Employee::with('department')->chunk(200, function ($rows) use ($out) {
            foreach ($rows as $e) {
                fputcsv($out, [$e->name, $e->email, $e->department->name ?? '']);
            }
        });

        fclose($out);
    }, 'employees.csv');
}
```

Route: `Route::get('/employees/export', [EmployeeController::class, 'export'])->name('employees.export');`
(Put it **before** `Route::resource('employees', ...)`, otherwise `export` is treated as an `{employee}` id.)

PDF (only if the test asks):

```bash
composer require barryvdh/laravel-dompdf
```

```php
use Barryvdh\DomPDF\Facade\Pdf;

return Pdf::loadView('pdf.employees', compact('employees'))->download('employees.pdf');
```

---

### 7. Jobs and queues

```bash
php artisan make:job SendLeaveNotification
php artisan make:queue-table      # only if the jobs table doesn't exist
php artisan migrate
php artisan queue:work            # must be running for queued jobs to execute
```

`.env`: `QUEUE_CONNECTION=database`

```php
// Job class
public function __construct(public Leave $leave) {}

public function handle(): void
{
    Mail::to($this->leave->user->email)->send(new LeaveStatusMail($this->leave));
}

// Dispatch
SendLeaveNotification::dispatch($leave);
```

---

### 8. Mail

```bash
php artisan make:mail LeaveStatusMail
```

`.env` for testing: `MAIL_MAILER=log` (then check `storage/logs/laravel.log`)

```php
// LeaveStatusMail
public function __construct(public Leave $leave) {}

public function envelope(): Envelope
{
    return new Envelope(subject: 'Leave ' . ucfirst($this->leave->status));
}

public function content(): Content
{
    return new Content(view: 'emails.leave-status');
}
```

---

### 9. Events and listeners

```bash
php artisan make:event LeaveApproved
php artisan make:listener SendLeaveApprovedMail --event=LeaveApproved
```

```php
// Event
public function __construct(public Leave $leave) {}

// Listener
public function handle(LeaveApproved $event): void
{
    Mail::to($event->leave->user->email)->send(new LeaveStatusMail($event->leave));
}

// Fire it
event(new LeaveApproved($leave));
```

(Laravel 11+ finds listeners automatically; you don't need to register them.)

---

### 10. Scheduler and Artisan command

```bash
php artisan make:command ExpireLeaves
```

```php
// app/Console/Commands/ExpireLeaves.php
protected $signature = 'leaves:expire';

public function handle(): void
{
    Leave::where('status', 'pending')->where('to_date', '<', today())->update(['status' => 'rejected']);
    $this->info('Expired leaves updated');
}
```

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('leaves:expire')->daily();
```

```bash
php artisan leaves:expire     # run manually
php artisan schedule:run      # run the due scheduled tasks
php artisan schedule:list
```

---

### 11. Database transactions

```php
DB::transaction(function () use ($request) {
    $employee = Employee::create($request->validated());
    $employee->projects()->sync($request->project_ids ?? []);
});
// If anything fails, everything is rolled back.
```

---

### 12. Local scope (clean queries)

```php
// Model
public function scopePending($query)
{
    return $query->where('status', 'pending');
}

// Usage
Leave::pending()->count();
```

---

### 13. Accessor

```php
use Illuminate\Database\Eloquent\Casts\Attribute;

protected function fullName(): Attribute
{
    return Attribute::get(fn () => "{$this->first_name} {$this->last_name}");
}

// Usage
$employee->full_name;
```

---

### 14. Feature test (bonus points)

```bash
php artisan make:test EmployeeTest
php artisan test
```

```php
use Illuminate\Foundation\Testing\RefreshDatabase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_employee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/admin/employees', ['name' => 'Test', 'email' => 'test@test.com'])
            ->assertRedirect();

        $this->assertDatabaseHas('employees', ['email' => 'test@test.com']);
    }

    public function test_employee_cannot_access_admin_page(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }
}
```

---

## Quick troubleshooting

| Problem | Fix |
|---|---|
| `Unable to locate file in Vite manifest` | Make the `@vite([...])` paths match `vite.config.js` inputs, then `npm run build` |
| Dropdown/modal not opening | `resources/js/app.js` needs `import './bootstrap';`, use `data-bs-toggle`, then `npm run build` |
| Pagination looks broken | `Paginator::useBootstrapFive();` in `AppServiceProvider::boot()` |
| 403 on a button | The link goes to another role's route; wrap it in `@if(auth()->user()->role === '...')` |
| Two routes with the same name | Use unique names (`admin.dashboard`, `employee.dashboard`) |
| `Class not found` | `composer dump-autoload` |
| Changes not showing | `php artisan optimize:clear` |
| Mass assignment error | Add the column to `$fillable` |
