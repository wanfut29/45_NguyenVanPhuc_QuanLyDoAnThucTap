<?php
/**
 * ERP Mock Data Provider
 * Can be used as a standalone class or via the erp_api.php endpoint.
 */

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden.');
}

require_once __DIR__ . '/../vendor/autoload.php';

class ErpMockProvider
{
    private $faker;

    public function __construct()
    {
        $this->faker = Faker\Factory::create('vi_VN');
    }

    public function getData(string $type, int $limit, int $offset): array
    {
        $data = [];
        if ($type === 'students') {
            for ($i = 0; $i < $limit; $i++) {
                $id = 10000 + $offset + $i;
                $year = $this->faker->randomElement(['21', '22', '23', '24']);
                $major = $this->faker->randomElement(['KTPM', 'CNTT', 'KHMT', 'HTTT', 'DTVT']);
                $classNum = $this->faker->numberBetween(1, 4);
                $studentCode = $major . $year . str_pad((string)$this->faker->numberBetween(1, 99), 2, '0', STR_PAD_LEFT);
                
                $data[] = [
                    'student_code' => $studentCode,
                    'full_name' => $this->faker->name(),
                    'email' => strtolower($studentCode) . '@student.ctut.edu.vn',
                    'phone' => $this->faker->phoneNumber(),
                    'class_name' => $major . $year . '0' . $classNum,
                    'department' => 'Khoa Công nghệ thông tin',
                    'gpa' => $this->faker->randomFloat(2, 2.0, 4.0),
                    'credits_accumulated' => $this->faker->numberBetween(100, 140),
                    'thesis_eligible' => $this->faker->boolean(80)
                ];
            }
        } elseif ($type === 'lecturers') {
            for ($i = 0; $i < $limit; $i++) {
                $id = 5000 + $offset + $i;
                $data[] = [
                    'id' => $id,
                    'full_name' => $this->faker->name(),
                    'email' => $this->faker->email(),
                    'phone' => $this->faker->phoneNumber(),
                    'department' => 'Khoa Công nghệ thông tin',
                    'academic_rank' => $this->faker->randomElement(['Thạc sĩ', 'Tiến sĩ', 'PGS.TS', 'Giảng viên']),
                    'expertise' => $this->faker->sentence(10),
                    'max_students' => $this->faker->numberBetween(5, 15)
                ];
            }
        }

        return [
            'success' => true,
            'data' => $data,
            'count' => count($data)
        ];
    }
}
