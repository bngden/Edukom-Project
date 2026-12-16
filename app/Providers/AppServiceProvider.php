<?php

namespace App\Providers;

use App\Domain\Distribution\InventoryDeviceCounts;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Readiness\DeviceCounts;
use App\Models\AssessmentActivity;
use App\Models\AttendanceCorrection;
use App\Models\Device;
use App\Models\DeviceIssueReport;
use App\Models\DeviceReferenceItem;
use App\Models\DistributionAssignment;
use App\Models\DocumentObligation;
use App\Models\DocumentType;
use App\Models\FollowUp;
use App\Models\HonorComponent;
use App\Models\HonorComponentRate;
use App\Models\LeaveRejectionReason;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\PayrollObjection;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\PolicyParameter;
use App\Models\PolicyParameterVersion;
use App\Models\ProcurementRequest;
use App\Models\Program;
use App\Models\RepairTicket;
use App\Models\ReplacementCase;
use App\Models\RetentionRun;
use App\Models\School;
use App\Models\SubstituteRequest;
use App\Models\TransportTierSet;
use App\Models\Tutor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Cache nilai parameter hanya selama satu request/job.
        $this->app->scoped(PolicyParameters::class);

        // Jumlah unit perangkat per Pertemuan: diganti implementasi inventaris saat AD-30/31 (TA3.2) dibangun.
        $this->app->bind(DeviceCounts::class, InventoryDeviceCounts::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Di balik proxy HTTPS (APP_URL https) seluruh tautan, aset, dan form memakai https agar tidak terjadi mixed content.
        // Dilewati pada lingkungan testing supaya tes tetap memakai http.
        if (! $this->app->environment('testing') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(
            (int) config('edukom.auth.login_rate_per_minute'),
        )->by('login|'.$request->ip()));

        // Alias subject_type riwayat perubahan agar mudah difilter. Tidak di-enforce; User sengaja tidak dipetakan
        // karena dipakai sebagai notifiable_type/tokenable_type pada data yang sudah ada.
        Relation::morphMap([
            'policy_parameter' => PolicyParameter::class,
            'policy_parameter_version' => PolicyParameterVersion::class,
            'honor_component' => HonorComponent::class,
            'honor_component_rate' => HonorComponentRate::class,
            'transport_tier_set' => TransportTierSet::class,
            'leave_rejection_reason' => LeaveRejectionReason::class,
            'retention_run' => RetentionRun::class,
            'payroll_period' => PayrollPeriod::class,
            'payroll_run' => PayrollRun::class,
            'payroll_slip' => PayrollSlip::class,
            'payroll_payment' => PayrollPayment::class,
            'payroll_objection' => PayrollObjection::class,
            'school' => School::class,
            'program' => Program::class,
            'tutor' => Tutor::class,
            'follow_up' => FollowUp::class,
            'device_reference' => DeviceReferenceItem::class,
            'assessment_activity' => AssessmentActivity::class,
            'document_type' => DocumentType::class,
            'document_obligation' => DocumentObligation::class,
            'device' => Device::class,
            'device_issue_report' => DeviceIssueReport::class,
            'repair_ticket' => RepairTicket::class,
            'distribution_assignment' => DistributionAssignment::class,
            'procurement_request' => ProcurementRequest::class,
            'meeting' => Meeting::class,
            'meeting_report' => MeetingReport::class,
            'replacement_case' => ReplacementCase::class,
            'substitute_request' => SubstituteRequest::class,
            'attendance_correction' => AttendanceCorrection::class,
            'leave_request' => LeaveRequest::class,
        ]);

        // Kolom standar tabel versi (lihat App\Domain\Versioning\HasEffectiveDating).
        // Tabel pemakai wajib menambah indeks (kolom deret, effective_from) sendiri.
        Blueprint::macro('effectiveDating', function () {
            /** @var Blueprint $this */
            $this->date('effective_from');
            $this->date('effective_to')->nullable();
            $this->text('reason')->nullable();
            $this->foreignId('created_by')->nullable()->constrained('users');
            $this->dateTime('cancelled_at', 6)->nullable();
            $this->foreignId('cancelled_by')->nullable()->constrained('users');
            $this->text('cancel_reason')->nullable();
        });
    }
}
