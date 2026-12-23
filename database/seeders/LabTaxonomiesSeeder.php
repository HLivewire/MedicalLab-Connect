<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Skill;
use App\Models\Specialization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LabTaxonomiesSeeder extends Seeder
{
    public function run(): void
    {
        $specializations = [
            ['name' => 'Hematology & Blood Transfusion', 'description' => 'Complete blood counts, coagulation studies, blood banking, cross-matching, and transfusion safety.', 'icon' => 'fa-tint'],
            ['name' => 'Clinical Microbiology & Parasitology', 'description' => 'Culture and sensitivity testing, TB microscopy, malaria diagnostics, and antimicrobial stewardship.', 'icon' => 'fa-microscope'],
            ['name' => 'Clinical Chemistry & Biochemistry', 'description' => 'Renal, liver, lipid, cardiac, and endocrine profiling using automated clinical analyzers.', 'icon' => 'fa-flask'],
            ['name' => 'Molecular Diagnostics & PCR', 'description' => 'HIV viral load, GeneXpert MTB/RIF, RT-PCR, nucleic acid extraction, and genomic testing.', 'icon' => 'fa-dna'],
            ['name' => 'Histopathology & Cytology', 'description' => 'Tissue processing, microtomy, immunohistochemistry, Pap smears, and oncology diagnostics.', 'icon' => 'fa-vials'],
            ['name' => 'Immunology & Serology', 'description' => 'ELISA, rapid diagnostic tests, autoimmune panels, and infectious disease serology.', 'icon' => 'fa-shield-virus'],
            ['name' => 'Quality Assurance & ISO 15189', 'description' => 'Laboratory Quality Management Systems (QMS), SLIPTA audits, EQA, and internal quality control.', 'icon' => 'fa-check-double'],
            ['name' => 'Biosafety & Laboratory Management', 'description' => 'BSL-2/BSL-3 compliance, laboratory supply chain, LIMS administration, and equipment calibration.', 'icon' => 'fa-hospital'],
        ];

        foreach ($specializations as $item) {
            Specialization::firstOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'icon' => $item['icon'],
                ]
            );
        }

        $skills = [
            ['GeneXpert MTB/RIF', 'equipment'],
            ['Roche Cobas Analyzers', 'equipment'],
            ['Sysmex Hematology Analyzers', 'equipment'],
            ['Mindray Chemistry Analyzers', 'equipment'],
            ['Real-Time PCR (RT-PCR)', 'molecular'],
            ['ELISA & Immunoassays', 'immunology'],
            ['Phlebotomy & Sample Processing', 'clinical'],
            ['Blood Banking & Cross-Matching', 'hematology'],
            ['Microbiology Culture & AST', 'microbiology'],
            ['Malaria Microscopy & RDT', 'parasitology'],
            ['ISO 15189 / SLIPTA QMS', 'quality'],
            ['Internal Quality Control (IQC)', 'quality'],
            ['Laboratory Information Systems (LIMS)', 'digital'],
            ['Biosafety & Waste Management', 'safety'],
            ['Histopathology Staining & Microtomy', 'pathology'],
        ];

        foreach ($skills as [$name, $category]) {
            Skill::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'category' => $category]
            );
        }

        $categories = [
            ['Quality Assurance & ISO 15189', 'Best practices for laboratory accreditation, EQA, and quality management in Tanzania.'],
            ['Diagnostic Technologies', 'Updates on modern analyzers, molecular diagnostics, and point-of-care systems.'],
            ['Clinical Research & Case Studies', 'Peer-shared laboratory findings, case discussions, and public health surveillance.'],
            ['Career & Professional Education', 'HLPC licensing guidance, CPD opportunities, and lab career development.'],
            ['Biosafety & Lab Operations', 'Infection control, specimen transport, and sustainable laboratory workflows.'],
        ];

        foreach ($categories as [$name, $description]) {
            BlogCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description]
            );
        }

        foreach (['HLPC', 'ISO 15189', 'PCR', 'Hematology', 'Microbiology', 'Quality Control', 'Biosafety', 'Tanzania Healthcare', 'Career Tips', 'Equipment'] as $tag) {
            BlogTag::firstOrCreate(['slug' => Str::slug($tag)], ['name' => $tag]);
        }
    }
}
