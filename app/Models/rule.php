<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $fillable = ['name','points','description'];

    public function violations()
    {
        return $this->hasMany(Violation::class);
    }
}
