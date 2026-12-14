<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model {

    protected $table = "categorie";
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'nom'
    ];

    public function sections(){
        return $this->hasMany(Section::class);
    }
}