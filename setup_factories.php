<?php

$modelsDir = 'c:/laragon/www/sistema_gestion_nota/app/Models/';
$factoriesDir = 'c:/laragon/www/sistema_gestion_nota/database/factories/';

// Update Models to include HasFactory
$models = ['AcademicYear.php', 'Course.php', 'Section.php'];
foreach ($models as $modelFile) {
    $path = $modelsDir . $modelFile;
    $content = file_get_contents($path);
    if (!str_contains($content, 'use Illuminate\Database\Eloquent\Factories\HasFactory;')) {
        $content = str_replace(
            "use Illuminate\Database\Eloquent\Model;",
            "use Illuminate\Database\Eloquent\Model;\nuse Illuminate\Database\Eloquent\Factories\HasFactory;",
            $content
        );
        $content = preg_replace(
            '/class \w+ extends Model\s*\{/',
            "$0\n    use HasFactory;",
            $content
        );
        file_put_contents($path, $content);
        echo "Updated Model: $modelFile\n";
    }
}

// Update Factories definition
$factoryAcademicYear = $factoriesDir . 'AcademicYearFactory.php';
$content = file_get_contents($factoryAcademicYear);
$content = preg_replace(
    "/return \[.*\];/s",
    "return [\n            'year' => date('Y'),\n            'start_date' => date('Y-m-d'),\n            'end_date' => date('Y-m-d', strtotime('+1 year')),\n            'status' => 'ACTIVE',\n        ];",
    $content
);
file_put_contents($factoryAcademicYear, $content);

$factoryCourse = $factoriesDir . 'CourseFactory.php';
$content = file_get_contents($factoryCourse);
$content = preg_replace(
    "/return \[.*\];/s",
    "return [\n            'name' => 'Grade ' . fake()->numberBetween(1, 11),\n            'level' => 'MIDDLE',\n        ];",
    $content
);
file_put_contents($factoryCourse, $content);

$factorySection = $factoriesDir . 'SectionFactory.php';
$content = file_get_contents($factorySection);
$content = preg_replace(
    "/return \[.*\];/s",
    "return [\n            'name' => fake()->randomLetter(),\n            'capacity' => 30,\n        ];",
    $content
);
file_put_contents($factorySection, $content);

echo "Updated Factories.\n";
