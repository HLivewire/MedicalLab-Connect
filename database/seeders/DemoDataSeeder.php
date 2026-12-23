<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\ApplicationStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\BlogPostStatus;
use App\Enums\CommentStatus;
use App\Enums\EmploymentType;
use App\Enums\InstitutionType;
use App\Enums\JobApprovalStatus;
use App\Enums\JobStatus;
use App\Enums\LabCadre;
use App\Enums\LicenseStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\ApplicationStatusHistory;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Education;
use App\Models\Institution;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\Region;
use App\Models\Skill;
use App\Models\Specialization;
use App\Models\User;
use App\Models\WorkExperience;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Default Super Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@clinicallabconnect.co.tz'],
            [
                'name' => 'Dr. Joseph Mwakipesile',
                'phone' => '+255712000001',
                'password' => $password,
                'role' => UserRole::Admin,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['admin']);

        $dar = Region::where('name', 'Dar es Salaam')->first();
        $arusha = Region::where('name', 'Arusha')->first();
        $mwanza = Region::where('name', 'Mwanza')->first();
        $dodoma = Region::where('name', 'Dodoma')->first();
        $kili = Region::where('name', 'Kilimanjaro')->first();

        $specHema = Specialization::where('slug', 'hematology-blood-transfusion')->first();
        $specMicro = Specialization::where('slug', 'clinical-microbiology-parasitology')->first();
        $specChem = Specialization::where('slug', 'clinical-chemistry-biochemistry')->first();
        $specMol = Specialization::where('slug', 'molecular-diagnostics-pcr')->first();
        $specQa = Specialization::where('slug', 'quality-assurance-iso-15189')->first();

        // 2. Employers & Institutions
        $employersData = [
            [
                'user_name' => 'Grace Mwambene',
                'email' => 'hr@muhimbililab.co.tz',
                'phone' => '+255754100201',
                'inst_name' => 'Muhimbili Specialized Diagnostic Lab',
                'type' => InstitutionType::PrivateHospital,
                'reg_no' => 'MOH-TZ-LAB-2019-0412',
                'region' => $dar,
                'address' => 'Upanga West, Dar es Salaam',
                'desc' => 'ISO 15189 accredited clinical diagnostics and pathology referral laboratory serving hospitals across Dar es Salaam and coastal Tanzania.',
                'status' => VerificationStatus::Verified,
            ],
            [
                'user_name' => 'Emmanuel Lyimo',
                'email' => 'careers@kclabs.co.tz',
                'phone' => '+255754100202',
                'inst_name' => 'Kilimanjaro Clinical Reference Laboratory',
                'type' => InstitutionType::PrivateLaboratory,
                'reg_no' => 'MOH-TZ-LAB-2021-0884',
                'region' => $kili,
                'address' => 'Moshi Municipal, Kilimanjaro',
                'desc' => 'High-throughput private diagnostic laboratory specializing in molecular biology, microbiology, and maternal-child clinical chemistry.',
                'status' => VerificationStatus::Verified,
            ],
            [
                'user_name' => 'Beatrice Nchimbi',
                'email' => 'hr@lakezonediagnostics.co.tz',
                'phone' => '+255754100203',
                'inst_name' => 'Lake Zone Medical Diagnostics',
                'type' => InstitutionType::DiagnosticCenter,
                'reg_no' => 'MOH-TZ-LAB-2023-1129',
                'region' => $mwanza,
                'address' => 'Nyamagana, Mwanza',
                'desc' => 'Modern diagnostic center offering 24/7 hematology, parasitology, and biochemistry testing for Lake Zone clinics.',
                'status' => VerificationStatus::Verified,
            ],
            [
                'user_name' => 'Salum Juma',
                'email' => 'admin@dodomaprivatelab.co.tz',
                'phone' => '+255754100204',
                'inst_name' => 'Dodoma Central Clinical Lab',
                'type' => InstitutionType::PrivateLaboratory,
                'reg_no' => 'MOH-TZ-LAB-2026-0091',
                'region' => $dodoma,
                'address' => 'Uhindini, Dodoma City',
                'desc' => 'Newly established diagnostic facility seeking HLPC-registered technologists.',
                'status' => VerificationStatus::Pending,
            ],
        ];

        $institutions = [];
        foreach ($employersData as $data) {
            $empUser = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['user_name'],
                    'phone' => $data['phone'],
                    'password' => $password,
                    'role' => UserRole::Employer,
                    'status' => AccountStatus::Active,
                    'email_verified_at' => now(),
                ]
            );
            $empUser->syncRoles(['employer']);

            $institutions[] = Institution::firstOrCreate(
                ['user_id' => $empUser->id],
                [
                    'name' => $data['inst_name'],
                    'slug' => Str::slug($data['inst_name']),
                    'institution_type' => $data['type'],
                    'registration_number' => $data['reg_no'],
                    'region_id' => $data['region']?->id,
                    'address' => $data['address'],
                    'contact_email' => $data['email'],
                    'contact_phone' => $data['phone'],
                    'description' => $data['desc'],
                    'verification_status' => $data['status'],
                    'verified_by' => $data['status'] === VerificationStatus::Verified ? $admin->id : null,
                    'verified_at' => $data['status'] === VerificationStatus::Verified ? now()->subDays(14) : null,
                ]
            );
        }

        // 3. Medical Laboratory Professionals
        $professionalsData = [
            [
                'name' => 'Amina Hassan Mwinyi',
                'email' => 'amina.hassan@clinicallab.tz',
                'phone' => '+255713200101',
                'gender' => 'female',
                'cadre' => LabCadre::Scientist,
                'headline' => 'Senior Health Laboratory Scientist — Hematology & ISO 15189 QMS',
                'bio' => 'HLPC-registered Health Laboratory Scientist with 7 years of hospital and referral lab experience in hematology, coagulation diagnostics, and SLIPTA/ISO 15189 internal auditing.',
                'exp' => 7,
                'qual' => 'BSc Medical Laboratory Sciences (MUHAS)',
                'region' => $dar,
                'avail' => AvailabilityStatus::OpenToOffers,
                'photo' => 'front/uploads/doctor_1767674201.png',
                'reg' => 'HLPC-SCI-2019-4412',
                'lic' => 'LIC-2026-8821',
                'lic_status' => LicenseStatus::Active,
                'expiry' => now()->addMonths(8),
                'verified' => true,
                'specs' => array_filter([$specHema?->id, $specQa?->id]),
            ],
            [
                'name' => 'Juma Mwakalinga',
                'email' => 'juma.mwakalinga@clinicallab.tz',
                'phone' => '+255713200102',
                'gender' => 'male',
                'cadre' => LabCadre::Technologist,
                'headline' => 'Clinical Microbiology & TB Molecular Diagnostics Specialist',
                'bio' => 'Dedicated medical laboratory technologist experienced in culture & AST, GeneXpert MTB/RIF workflows, and biosafety level 2 operations.',
                'exp' => 5,
                'qual' => 'Diploma in Medical Laboratory Sciences (KCMC)',
                'region' => $arusha,
                'avail' => AvailabilityStatus::Available,
                'photo' => 'front/uploads/doctor_1767675182.png',
                'reg' => 'HLPC-TEC-2021-3190',
                'lic' => 'LIC-2026-4419',
                'lic_status' => LicenseStatus::Active,
                'expiry' => now()->addMonths(5),
                'verified' => true,
                'specs' => array_filter([$specMicro?->id, $specMol?->id]),
            ],
            [
                'name' => 'Neema Gabriel Mkumbo',
                'email' => 'neema.mkumbo@clinicallab.tz',
                'phone' => '+255713200103',
                'gender' => 'female',
                'cadre' => LabCadre::Scientist,
                'headline' => 'Molecular Biology & RT-PCR Laboratory Scientist',
                'bio' => 'Molecular laboratory scientist skilled in HIV viral load testing, Cobas & GeneXpert platforms, and molecular quality assurance.',
                'exp' => 4,
                'qual' => 'BSc Medical Laboratory Sciences (CUHAS)',
                'region' => $mwanza,
                'avail' => AvailabilityStatus::Available,
                'photo' => null,
                'reg' => 'HLPC-SCI-2022-5501',
                'lic' => 'LIC-2026-1022',
                'lic_status' => LicenseStatus::Active,
                'expiry' => now()->addDays(18),
                'verified' => true,
                'specs' => array_filter([$specMol?->id, $specChem?->id]),
            ],
            [
                'name' => 'Baraka Elias Kimaro',
                'email' => 'baraka.kimaro@clinicallab.tz',
                'phone' => '+255713200104',
                'gender' => 'male',
                'cadre' => LabCadre::Technologist,
                'headline' => 'Clinical Chemistry & Automated Analyzers Technologist',
                'bio' => 'Skilled in Mindray & Roche Cobas chemistry analyzers, daily IQC troubleshooting, and turnaround time optimization.',
                'exp' => 3,
                'qual' => 'Diploma in Medical Laboratory Sciences (MUHAS)',
                'region' => $dodoma,
                'avail' => AvailabilityStatus::LocumOnly,
                'photo' => null,
                'reg' => 'HLPC-TEC-2024-7740',
                'lic' => 'LIC-2026-7740',
                'lic_status' => LicenseStatus::PendingVerification,
                'expiry' => now()->addYear(),
                'verified' => false,
                'specs' => array_filter([$specChem?->id]),
            ],
        ];

        $allSkillIds = Skill::pluck('id')->all();
        $profiles = [];

        foreach ($professionalsData as $idx => $p) {
            $profUser = User::firstOrCreate(
                ['email' => $p['email']],
                [
                    'name' => $p['name'],
                    'phone' => $p['phone'],
                    'password' => $password,
                    'role' => UserRole::Professional,
                    'status' => AccountStatus::Active,
                    'email_verified_at' => now(),
                ]
            );
            $profUser->syncRoles(['professional']);

            $profile = ProfessionalProfile::updateOrCreate(
                ['user_id' => $profUser->id],
                [
                    'slug' => Str::slug($p['name']),
                    'gender' => $p['gender'],
                    'cadre' => $p['cadre'],
                    'headline' => $p['headline'],
                    'bio' => $p['bio'],
                    'years_of_experience' => $p['exp'],
                    'highest_qualification' => $p['qual'],
                    'region_id' => $p['region']?->id,
                    'availability_status' => $p['avail'],
                    'profile_photo_path' => $p['photo'],
                    'is_public' => true,
                    'is_verified' => $p['verified'],
                ]
            );

            $profile->specializations()->sync($p['specs']);
            if ($allSkillIds !== []) {
                $profile->skills()->sync(array_slice($allSkillIds, $idx * 2, 5));
            }

            ProfessionalLicense::firstOrCreate(
                ['registration_number' => $p['reg']],
                [
                    'professional_profile_id' => $profile->id,
                    'regulatory_body' => 'Health Laboratory Practitioners Council (HLPC)',
                    'license_number' => $p['lic'],
                    'issue_date' => now()->subMonths(4),
                    'expiry_date' => $p['expiry'],
                    'status' => $p['lic_status'],
                    'verified_by' => $p['verified'] ? $admin->id : null,
                    'verified_at' => $p['verified'] ? now()->subDays(10) : null,
                ]
            );

            if ($profile->educations()->count() === 0) {
                Education::create([
                    'professional_profile_id' => $profile->id,
                    'institution_name' => 'Muhimbili University of Health and Allied Sciences (MUHAS)',
                    'qualification_level' => str_contains($p['qual'], 'BSc') ? 'Bachelor Degree' : 'Diploma',
                    'field_of_study' => 'Medical Laboratory Sciences',
                    'start_year' => 2015,
                    'end_year' => 2018,
                    'verification_status' => $p['verified'] ? VerificationStatus::Verified : VerificationStatus::Pending,
                ]);
            }

            if ($profile->workExperiences()->count() === 0) {
                WorkExperience::create([
                    'professional_profile_id' => $profile->id,
                    'organization_name' => 'Regional Referral Hospital Laboratory',
                    'job_title' => $p['cadre']->label(),
                    'department' => 'Clinical Diagnostics',
                    'start_date' => now()->subYears(max(1, $p['exp'] - 1)),
                    'is_current' => true,
                    'responsibilities' => 'Performed routine and specialized diagnostic testing, internal quality control, equipment maintenance, and biosafety compliance.',
                ]);
            }

            $profiles[] = $profile;
        }

        // 4. Job Vacancies
        $vacanciesData = [
            [
                'inst' => $institutions[0],
                'title' => 'Senior Medical Laboratory Scientist — Hematology',
                'spec' => $specHema,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $dar,
                'min_exp' => 3,
                'sal_min' => 2200000,
                'sal_max' => 3200000,
                'deadline' => now()->addDays(25),
                'approval' => JobApprovalStatus::Approved,
                'desc' => "Lead daily hematology and blood transfusion workflows at our ISO 15189 accredited Dar es Salaam facility.\n\nYou will oversee Sysmex analyzers, validate peripheral blood smears, mentor junior technologists, and maintain strict quality control records.",
                'req' => "- BSc in Medical Laboratory Sciences\n- Active HLPC Registration & Practising Licence\n- Minimum 3 years clinical hematology experience\n- Proficiency in ISO 15189 QMS & LIMS",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'Molecular Diagnostics & PCR Technologist',
                'spec' => $specMol,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::FullTime,
                'region' => $kili,
                'min_exp' => 2,
                'sal_min' => 1800000,
                'sal_max' => 2500000,
                'deadline' => now()->addDays(20),
                'approval' => JobApprovalStatus::Approved,
                'desc' => "Join Kilimanjaro Clinical Reference Laboratory to operate RT-PCR and GeneXpert MTB/RIF molecular diagnostic assays.\n\nResponsible for nucleic acid extraction, assay validation, biosafety compliance, and timely reporting.",
                'req' => "- Diploma or BSc in Medical Laboratory Sciences\n- Valid HLPC Practising Licence\n- Hands-on experience with PCR / GeneXpert systems\n- Strong contamination control discipline",
            ],
            [
                'inst' => $institutions[2],
                'title' => 'Clinical Chemistry Laboratory Technologist (Night Shift / Locum)',
                'spec' => $specChem,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::Locum,
                'region' => $mwanza,
                'min_exp' => 1,
                'sal_min' => 1400000,
                'sal_max' => 1900000,
                'deadline' => now()->addDays(15),
                'approval' => JobApprovalStatus::Approved,
                'desc' => "Operate automated clinical chemistry analyzers (Mindray & Cobas) during evening and weekend diagnostic shifts in Mwanza.\n\nIdeal for a detail-oriented technologist seeking flexible locum engagements with prompt monthly compensation.",
                'req' => "- Diploma in Medical Laboratory Sciences\n- Active HLPC Licence\n- Experience with automated biochemistry analyzers & IQC",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'Laboratory Quality Assurance Officer (ISO 15189)',
                'spec' => $specQa,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::Contract,
                'region' => $dar,
                'min_exp' => 4,
                'sal_min' => 2800000,
                'sal_max' => 3800000,
                'deadline' => now()->addDays(30),
                'approval' => JobApprovalStatus::Pending,
                'desc' => 'Coordinate EQA/PT proficiency programs, internal audits, SOP version control, and accreditation readiness across our satellite laboratories.',
                'req' => "- BSc/MSc in Medical Laboratory Sciences\n- Certified ISO 15189 Internal Auditor\n- Active HLPC registration",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'Clinical Microbiology & Culture Specialist',
                'spec' => $specMicro,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $dar,
                'min_exp' => 2,
                'sal_min' => 2000000,
                'sal_max' => 2700000,
                'deadline' => now()->addDays(24),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Perform bacterial cultures, antimicrobial susceptibility testing (AST), Gram microscopy, and hospital infection surveillance in Dar es Salaam.',
                'req' => "- BSc in Medical Laboratory Sciences\n- Active HLPC Practising Licence\n- Experience with clinical bacteriology & biosafety",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'Blood Bank & Immunohematology Technologist',
                'spec' => $specHema,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::FullTime,
                'region' => $arusha,
                'min_exp' => 2,
                'sal_min' => 1600000,
                'sal_max' => 2200000,
                'deadline' => now()->addDays(19),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Manage blood grouping, cross-matching, cold-chain monitoring, and transfusion screening assays at our Northern Zone referral laboratory.',
                'req' => "- Diploma in Medical Laboratory Sciences\n- Valid HLPC registration\n- Experience in blood transfusion services",
            ],
            [
                'inst' => $institutions[2],
                'title' => 'Histopathology & Cytology Laboratory Scientist',
                'spec' => $specQa,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $mwanza,
                'min_exp' => 3,
                'sal_min' => 2300000,
                'sal_max' => 3000000,
                'deadline' => now()->addDays(28),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Oversee tissue processing, paraffin embedding, microtomy, H&E staining, and Pap smear screening supporting oncology clinicians.',
                'req' => "- BSc in Medical Laboratory Sciences\n- Active HLPC Licence\n- Demonstrated histopathology bench proficiency",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'Phlebotomy & Sample Reception Supervisor',
                'spec' => $specChem,
                'cadre' => LabCadre::Technician,
                'type' => EmploymentType::FullTime,
                'region' => $dar,
                'min_exp' => 2,
                'sal_min' => 1200000,
                'sal_max' => 1650000,
                'deadline' => now()->addDays(17),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Coordinate outpatient phlebotomy, pre-analytical specimen verification, barcoding, and LIMS registration with excellent patient care.',
                'req' => "- Certificate or Diploma in Medical Laboratory Sciences\n- Strong venipuncture & pre-analytical accuracy",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'GeneXpert & TB Reference Lab Technologist',
                'spec' => $specMol,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::Contract,
                'region' => $kili,
                'min_exp' => 2,
                'sal_min' => 1900000,
                'sal_max' => 2500000,
                'deadline' => now()->addDays(22),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Operate multi-module GeneXpert MTB/RIF instruments, manage AFB fluorescence microscopy, and coordinate district specimen referrals.',
                'req' => "- Diploma/BSc Medical Laboratory Sciences\n- Active HLPC Licence\n- GeneXpert & BSL-2 operational experience",
            ],
            [
                'inst' => $institutions[2],
                'title' => 'Immunology & Serology Bench Technologist',
                'spec' => $specMicro,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::FullTime,
                'region' => $dodoma,
                'min_exp' => 1,
                'sal_min' => 1500000,
                'sal_max' => 2100000,
                'deadline' => now()->addDays(26),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Perform automated ELISA assays, infectious disease serology panels, and daily quality control validations in Dodoma.',
                'req' => "- Diploma in Medical Laboratory Sciences\n- Valid HLPC registration\n- ELISA & rapid serology testing experience",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'LIMS & Laboratory Data Quality Coordinator',
                'spec' => $specQa,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $dar,
                'min_exp' => 3,
                'sal_min' => 2400000,
                'sal_max' => 3100000,
                'deadline' => now()->addDays(21),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Administer laboratory information management systems, interface automated analyzers, monitor turnaround times, and compile MoH diagnostic reports.',
                'req' => "- BSc Medical Laboratory Sciences\n- LIMS administration & HL7 analyzer interfacing experience",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'Parasitology & Malaria Microscopy Technologist',
                'spec' => $specMicro,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::Locum,
                'region' => $arusha,
                'min_exp' => 1,
                'sal_min' => 1300000,
                'sal_max' => 1750000,
                'deadline' => now()->addDays(14),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Deliver accurate thick/thin malaria blood smear microscopy, stool parasitology, and urinalysis coverage across busy outpatient shifts.',
                'req' => "- Diploma in Medical Laboratory Sciences\n- Active HLPC Licence\n- WHO-standard malaria microscopy competence",
            ],
            [
                'inst' => $institutions[2],
                'title' => 'Laboratory Biosafety & Equipment Maintenance Officer',
                'spec' => $specQa,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $mwanza,
                'min_exp' => 3,
                'sal_min' => 2100000,
                'sal_max' => 2900000,
                'deadline' => now()->addDays(29),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Lead laboratory biosafety audits, waste segregation protocols, preventive analyzer maintenance schedules, and cold-chain temperature monitoring.',
                'req' => "- BSc Medical Laboratory Sciences\n- Certified biosafety officer training\n- Active HLPC Licence",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'Junior Medical Laboratory Technologist — General Bench',
                'spec' => $specChem,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::Internship,
                'region' => $dar,
                'min_exp' => 0,
                'sal_min' => 900000,
                'sal_max' => 1300000,
                'deadline' => now()->addDays(23),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Structured rotational placement across hematology, clinical chemistry, parasitology, and serology benches with senior scientist mentorship.',
                'req' => "- Recent Diploma/BSc graduate in Medical Laboratory Sciences\n- Provisional or full HLPC registration",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'HIV Viral Load & Early Infant Diagnosis Scientist',
                'spec' => $specMol,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::Contract,
                'region' => $kili,
                'min_exp' => 2,
                'sal_min' => 2500000,
                'sal_max' => 3300000,
                'deadline' => now()->addDays(27),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Process dried blood spot (DBS) and plasma specimens for HIV viral load and EID assays on high-throughput Cobas molecular platforms.',
                'req' => "- BSc Medical Laboratory Sciences\n- Active HLPC Licence\n- Molecular PCR & Cobas platform experience",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'Pediatric Hematology & Coagulation Technologist',
                'spec' => $specHema,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::FullTime,
                'region' => $dar,
                'min_exp' => 2,
                'sal_min' => 1700000,
                'sal_max' => 2300000,
                'deadline' => now()->addDays(24),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Support pediatric sickle cell screening, coagulation profiles, and Sysmex hematology benches at our specialized Upanga center.',
                'req' => "- Diploma/BSc Medical Laboratory Sciences\n- Active HLPC registration\n- Pediatric sample handling & hematology proficiency",
            ],
            [
                'inst' => $institutions[2],
                'title' => 'Antimicrobial Stewardship Microbiology Scientist',
                'spec' => $specMicro,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $mwanza,
                'min_exp' => 3,
                'sal_min' => 2200000,
                'sal_max' => 2900000,
                'deadline' => now()->addDays(25),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Compile antibiogram resistance trends, oversee blood culture automation, and collaborate with ICU physicians on antimicrobial stewardship.',
                'req' => "- BSc Medical Laboratory Sciences\n- Active HLPC Licence\n- Clinical microbiology & AST reporting expertise",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'Endocrinology & Fertility Immunoassay Technologist',
                'spec' => $specChem,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::FullTime,
                'region' => $arusha,
                'min_exp' => 2,
                'sal_min' => 1750000,
                'sal_max' => 2400000,
                'deadline' => now()->addDays(26),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Perform thyroid, reproductive hormone, and tumor marker chemiluminescence assays with strict daily Levey-Jennings QC tracking.',
                'req' => "- Diploma/BSc Medical Laboratory Sciences\n- Active HLPC registration\n- Immunoassay analyzer experience",
            ],
            [
                'inst' => $institutions[0],
                'title' => 'Point-of-Care Testing (POCT) Coordinator',
                'spec' => $specQa,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::Contract,
                'region' => $dodoma,
                'min_exp' => 3,
                'sal_min' => 2300000,
                'sal_max' => 3000000,
                'deadline' => now()->addDays(29),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Standardize point-of-care glucometers, HbA1c, blood gas analyzers, and rapid test quality audits across outpatient clinics in Dodoma.',
                'req' => "- BSc Medical Laboratory Sciences\n- Active HLPC Licence\n- Quality assurance & staff training background",
            ],
            [
                'inst' => $institutions[2],
                'title' => 'Weekend Locum Clinical Laboratory Technologist',
                'spec' => $specHema,
                'cadre' => LabCadre::Technologist,
                'type' => EmploymentType::Locum,
                'region' => $mwanza,
                'min_exp' => 1,
                'sal_min' => 1100000,
                'sal_max' => 1500000,
                'deadline' => now()->addDays(16),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Cover Saturday and Sunday diagnostic shifts across hematology, malaria microscopy, urinalysis, and emergency biochemistry panels.',
                'req' => "- Diploma in Medical Laboratory Sciences\n- Active HLPC Practising Licence",
            ],
            [
                'inst' => $institutions[1],
                'title' => 'Molecular Sequencing & Surveillance Lab Scientist',
                'spec' => $specMol,
                'cadre' => LabCadre::Scientist,
                'type' => EmploymentType::FullTime,
                'region' => $kili,
                'min_exp' => 3,
                'sal_min' => 2700000,
                'sal_max' => 3600000,
                'deadline' => now()->addDays(30),
                'approval' => JobApprovalStatus::Approved,
                'desc' => 'Execute molecular pathogen surveillance, library prep, RT-PCR validation, and biobanking SOPs in Northern Tanzania.',
                'req' => "- BSc/MSc Medical Laboratory Sciences or Molecular Biology\n- Active HLPC registration",
            ],
        ];

        $vacancies = [];
        foreach ($vacanciesData as $v) {
            $vacancies[] = JobVacancy::firstOrCreate(
                ['slug' => Str::slug($v['title'])],
                [
                    'institution_id' => $v['inst']->id,
                    'title' => $v['title'],
                    'specialization_id' => $v['spec']?->id,
                    'cadre_required' => $v['cadre'],
                    'employment_type' => $v['type'],
                    'region_id' => $v['region']?->id,
                    'description' => $v['desc'],
                    'requirements' => $v['req'],
                    'min_experience_years' => $v['min_exp'],
                    'salary_min' => $v['sal_min'],
                    'salary_max' => $v['sal_max'],
                    'salary_currency' => 'TZS',
                    'show_salary' => true,
                    'require_active_license' => true,
                    'application_deadline' => $v['deadline'],
                    'approval_status' => $v['approval'],
                    'approved_by' => $v['approval'] === JobApprovalStatus::Approved ? $admin->id : null,
                    'approved_at' => $v['approval'] === JobApprovalStatus::Approved ? now()->subDays(3) : null,
                    'status' => JobStatus::Open,
                ]
            );
        }

        // Sample Job Application
        if (isset($vacancies[0], $profiles[0])) {
            $app = JobApplication::firstOrCreate(
                [
                    'job_vacancy_id' => $vacancies[0]->id,
                    'professional_profile_id' => $profiles[0]->id,
                ],
                [
                    'cover_letter' => 'I bring 7 years of clinical hematology and ISO 15189 quality assurance leadership and an active HLPC licence.',
                    'status' => ApplicationStatus::Shortlisted,
                    'applied_at' => now()->subDays(2),
                ]
            );

            if ($app->statusHistories()->count() === 0) {
                ApplicationStatusHistory::create([
                    'job_application_id' => $app->id,
                    'from_status' => null,
                    'to_status' => ApplicationStatus::Submitted,
                    'changed_by' => $profiles[0]->user_id,
                    'note' => 'Application submitted via Clinical Lab Connect.',
                    'created_at' => now()->subDays(2),
                ]);
                ApplicationStatusHistory::create([
                    'job_application_id' => $app->id,
                    'from_status' => ApplicationStatus::Submitted,
                    'to_status' => ApplicationStatus::Shortlisted,
                    'changed_by' => $institutions[0]->user_id,
                    'note' => 'Strong hematology background and verified HLPC licence.',
                    'created_at' => now()->subDay(),
                ]);
            }
        }

        // 5. Knowledge Hub Blog Articles
        $catQa = BlogCategory::where('slug', 'quality-assurance-iso-15189')->first();
        $catTech = BlogCategory::where('slug', 'diagnostic-technologies')->first();
        $catCareer = BlogCategory::where('slug', 'career-professional-education')->first();
        $tagIds = BlogTag::pluck('id')->all();

        $posts = [
            [
                'author' => $profiles[0]->user,
                'cat' => $catQa,
                'title' => 'Preparing Your Private Laboratory in Tanzania for ISO 15189 Accreditation',
                'excerpt' => 'A practical roadmap covering SOP control, daily internal quality control (IQC), equipment calibration logs, and SLIPTA pre-audit checklists.',
                'content' => "Achieving ISO 15189 accreditation elevates diagnostic accuracy and clinician confidence across Tanzania's private and referral laboratories.\n\n### 1. Document & SOP Control\nEnsure every pre-analytical, analytical, and post-analytical procedure has an approved SOP reviewed annually and accessible at the bench.\n\n### 2. Daily Internal Quality Control (IQC)\nPlot Levey-Jennings charts consistently and enforce Westgard rules before releasing patient results.\n\n### 3. Staff Competency & HLPC Licencing\nMaintain up-to-date training logs, annual competency assessments, and verified Health Laboratory Practitioners Council (HLPC) licences for every practitioner.",
                'image' => 'front/uploads/post_1767608186.png',
                'status' => BlogPostStatus::Published,
            ],
            [
                'author' => $profiles[1]->user,
                'cat' => $catTech,
                'title' => 'Optimizing GeneXpert MTB/RIF & Molecular Workflows in Regional Hospitals',
                'excerpt' => 'How to reduce invalid cartridge rates, strengthen biosafety cabinet discipline, and cut specimen turnaround times in high-volume TB clinics.',
                'content' => "Rapid molecular testing has transformed tuberculosis and viral load management across East Africa.\n\n### Pre-Analytical Excellence\nMost invalid or error runs trace back to suboptimal sputum collection or sample reagent ratio errors. Training ward nurses alongside lab staff cuts error rates dramatically.\n\n### Preventive Maintenance\nSchedule weekly module checks, UPS backup verification, and temperature monitoring to safeguard cartridge integrity.",
                'image' => 'front/uploads/post_1767608350.png',
                'status' => BlogPostStatus::Published,
            ],
            [
                'author' => $profiles[2]->user,
                'cat' => $catCareer,
                'title' => 'How to Keep Your HLPC Practising Licence Active & Stand Out to Hospital Employers',
                'excerpt' => 'Key renewal timelines, CPD point planning, and building a verified digital portfolio that accelerates lab recruitment in Tanzania.',
                'content' => "Hospitals and accredited private labs increasingly require proof of an active HLPC practising licence before shortlisting candidates.\n\n### Track Expiry Early\nStart preparing renewal documentation at least 60 days prior to expiry so there is never a compliance gap.\n\n### Showcase Verified Competencies\nList specific diagnostic analyzers you operate (Sysmex, Cobas, Mindray, GeneXpert) and upload clear copies of your academic certificates and licence.",
                'image' => 'front/uploads/post_1767460638.jpg',
                'status' => BlogPostStatus::Published,
            ],
            [
                'author' => $profiles[3]->user,
                'cat' => $catTech,
                'title' => 'Troubleshooting Common Clinical Chemistry Calibration Drift',
                'excerpt' => 'Draft guide awaiting editorial approval on reagent storage, water quality, and calibrator stability.',
                'content' => 'Reagent stability and deionized water conductivity are two of the most overlooked causes of calibration drift in automated clinical chemistry analyzers...',
                'image' => 'front/uploads/post_1767608414.png',
                'status' => BlogPostStatus::PendingReview,
            ],
        ];

        foreach ($posts as $idx => $postData) {
            $post = BlogPost::firstOrCreate(
                ['slug' => Str::slug($postData['title'])],
                [
                    'author_id' => $postData['author']->id,
                    'blog_category_id' => $postData['cat']?->id,
                    'title' => $postData['title'],
                    'excerpt' => $postData['excerpt'],
                    'content' => $postData['content'],
                    'featured_image_path' => $postData['image'],
                    'status' => $postData['status'],
                    'reviewed_by' => $postData['status'] === BlogPostStatus::Published ? $admin->id : null,
                    'reviewed_at' => $postData['status'] === BlogPostStatus::Published ? now()->subDays(5 - $idx) : null,
                    'published_at' => $postData['status'] === BlogPostStatus::Published ? now()->subDays(5 - $idx) : null,
                    'views_count' => 45 + ($idx * 32),
                ]
            );

            if ($tagIds !== []) {
                $post->tags()->sync(array_slice($tagIds, $idx, 3));
            }

            if ($idx === 0 && $post->comments()->count() === 0) {
                BlogComment::create([
                    'blog_post_id' => $post->id,
                    'user_id' => $profiles[1]->user_id,
                    'body' => 'Very practical checklist! Maintaining Levey-Jennings reviews daily made our last SLIPTA assessment much smoother.',
                    'status' => CommentStatus::Approved,
                    'moderated_by' => $admin->id,
                    'moderated_at' => now()->subDays(2),
                ]);
            }
        }
    }
}
