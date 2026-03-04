<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Employee extends Model
{
    use HasFactory;

    /**
     * Vì cột id KHÔNG tự tăng (id là Zoho_ID),
     * nên ta cần tắt auto increment.
     */
    public $incrementing = false;

    /**
     * Kiểu dữ liệu của khóa chính (string).
     */
    protected $keyType = 'string';

    /**
     * Bảng tương ứng trong database.
     */
    protected $table = 'employees';

    /**
     * Các field có thể gán giá trị hàng loạt.
     */
    protected $fillable = [
        'id',
        'code',
        'first_name',
        'email',
        'role',
        'role_id',
        'department_name',
        'department_id',
        'designation_name',
        'designation_id',
        'report_to_name',
        'report_to_id',
        'location_name',
        'location_id',
        'note',
    ];
    public function getTableColumns()
    {
        return Schema::getColumnListing($this->getTable());
    }

    /**
     * Get display name for folder: "code - first_name".
     * Used for consistent folder naming to avoid duplicate key issues from Zoho display variations.
     */
    public function getFolderDisplayName(): string
    {
        $code = $this->code ? trim((string) $this->code) : null;
        $firstName = $this->first_name ? trim((string) $this->first_name) : null;

        if ($code && $firstName) {
            return "{$code} - {$firstName}";
        }
        if ($code) {
            return $code;
        }
        if ($firstName) {
            return $firstName;
        }

        return 'Unknown';
    }
}
