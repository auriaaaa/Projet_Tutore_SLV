<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model {

    protected $table = "categorie";
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    public function sections(){
        return $this->hasMany(Section::class);
    }
}