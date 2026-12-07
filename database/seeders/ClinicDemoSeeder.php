<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClinicDemoSeeder extends Seeder
{
    public function run()
    {
        $clinic = Clinic::firstOrCreate(
            ['code' => 'SHIFA-01'],
            [
                'name' => 'عيادة الشفاء التخصصية',
                'phone' => '01000000001',
                'address' => 'القاهرة - مدينة نصر - شارع عباس العقاد',
                'is_active' => true,
            ]
        );

        $settings = [
            'nurse_escalation_seconds' => ['120', 'مهلة إعادة تنبيه الممرض بالثواني بعد إنهاء الكشف'],
            'max_escalation_attempts' => ['3', 'الحد الأقصى لمرات إعادة التنبيه للممرض'],
            'default_slot_minutes' => ['20', 'المدة الافتراضية للكشف بالدقائق'],
            'max_file_size_mb' => ['10', 'الحد الأقصى لحجم الملف الطبي بالميجابايت'],
            'archive_after_days' => ['365', 'عدد الأيام قبل أرشفة الملفات القديمة'],
        ];

        foreach ($settings as $key => [$value, $description]) {
            ClinicSetting::updateOrCreate(
                ['clinic_id' => $clinic->id, 'setting_key' => $key],
                ['setting_value' => $value, 'description' => $description]
            );
        }

        $password = Hash::make('Clinic@123');

        $admin = User::updateOrCreate(
            ['email' => 'admin@clinic.local'],
            [
                'clinic_id' => $clinic->id,
                'name' => 'م. أحمد مدير النظام',
                'phone' => '01010000001',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        $drKarimUser = User::updateOrCreate(
            ['email' => 'karim@clinic.local'],
            [
                'clinic_id' => $clinic->id,
                'name' => 'د. كريم أحمد',
                'phone' => '01010000002',
                'password' => $password,
                'role' => User::ROLE_DOCTOR,
                'is_active' => true,
            ]
        );

        Doctor::updateOrCreate(
            ['user_id' => $drKarimUser->id],
            [
                'clinic_id' => $clinic->id,
                'specialty' => 'باطنة وقلب',
                'room_number' => 'غرفة 1',
                'consultation_fee' => 300.00,
                'followup_fee' => 100.00,
                'consultation_slot_minutes' => 20,
                'is_available' => true,
            ]
        );

        $drMonaUser = User::updateOrCreate(
            ['email' => 'mona@clinic.local'],
            [
                'clinic_id' => $clinic->id,
                'name' => 'د. منى سالم',
                'phone' => '01010000003',
                'password' => $password,
                'role' => User::ROLE_DOCTOR,
                'is_active' => true,
            ]
        );

        Doctor::updateOrCreate(
            ['user_id' => $drMonaUser->id],
            [
                'clinic_id' => $clinic->id,
                'specialty' => 'طب الأطفال',
                'room_number' => 'غرفة 2',
                'consultation_fee' => 250.00,
                'followup_fee' => 100.00,
                'consultation_slot_minutes' => 20,
                'is_available' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'nurse1@clinic.local'],
            [
                'clinic_id' => $clinic->id,
                'name' => 'سمر علي (تمريض)',
                'phone' => '01010000004',
                'password' => $password,
                'role' => User::ROLE_NURSE,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'nurse2@clinic.local'],
            [
                'clinic_id' => $clinic->id,
                'name' => 'هبة حسن (تمريض)',
                'phone' => '01010000005',
                'password' => $password,
                'role' => User::ROLE_NURSE,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'reception@clinic.local'],
            [
                'clinic_id' => $clinic->id,
                'name' => 'محمود طارق (الاستقبال)',
                'phone' => '01010000006',
                'password' => $password,
                'role' => User::ROLE_RECEPTION,
                'is_active' => true,
            ]
        );

        $services = [
            ['name' => 'كشف جديد', 'category' => 'consultation', 'default_price' => 300.00],
            ['name' => 'استشارة طبية', 'category' => 'review', 'default_price' => 150.00],
            ['name' => 'متابعة دورية', 'category' => 'followup', 'default_price' => 100.00],
            ['name' => 'رسم قلب (ECG)', 'category' => 'procedure', 'default_price' => 200.00],
            ['name' => 'قياس ضغط وسكر', 'category' => 'procedure', 'default_price' => 50.00],
        ];

        foreach ($services as $srv) {
            Service::firstOrCreate(
                ['clinic_id' => $clinic->id, 'name' => $srv['name']],
                ['category' => $srv['category'], 'default_price' => $srv['default_price'], 'is_active' => true]
            );
        }

        $patients = [
            [
                'patient_code' => 'PT-1001',
                'full_name' => 'أحمد محمد علي',
                'phone' => '01112223331',
                'gender' => 'male',
                'birth_date' => '1985-04-12',
                'blood_type' => 'A+',
                'allergies' => 'حساسية من البنسلين',
                'chronic_diseases' => 'ضغط دم مرتفع',
                'medical_history_notes' => 'يتابع بانتظام كل شهر.',
            ],
            [
                'patient_code' => 'PT-1002',
                'full_name' => 'سارة محمود حسن',
                'phone' => '01112223332',
                'gender' => 'female',
                'birth_date' => '1992-09-20',
                'blood_type' => 'O+',
                'allergies' => 'لا يوجد',
                'chronic_diseases' => 'السكري النوع الثاني',
                'medical_history_notes' => 'تحتاج متابعة سكر صائم.',
            ],
            [
                'patient_code' => 'PT-1003',
                'full_name' => 'يوسف إبراهيم مصطفى',
                'phone' => '01112223333',
                'gender' => 'male',
                'birth_date' => '2018-02-10',
                'blood_type' => 'B+',
                'allergies' => 'حساسية من الأسبرين',
                'chronic_diseases' => 'لا يوجد',
                'medical_history_notes' => 'زيارة أطفال.',
            ],
            [
                'patient_code' => 'PT-1004',
                'full_name' => 'فاطمة عبد الله سعيد',
                'phone' => '01112223334',
                'gender' => 'female',
                'birth_date' => '1978-11-05',
                'blood_type' => 'AB+',
                'allergies' => 'السلفا',
                'chronic_diseases' => 'ربو شعبي',
                'medical_history_notes' => 'تحمل بخاخ موسع شعب.',
            ],
        ];

        foreach ($patients as $patient) {
            Patient::firstOrCreate(
                ['patient_code' => $patient['patient_code']],
                array_merge($patient, [
                    'clinic_id' => $clinic->id,
                    'created_by' => $admin->id,
                ])
            );
        }
    }
}
