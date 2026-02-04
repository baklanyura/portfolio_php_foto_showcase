<?php

namespace App\Repositories;

use App\Models\OrderFunctionMeta;
use App\Models\OrderFunctionsList;
use App\Repositories\Interfaces\OrdersFunctionsRepositoryInterface;

class OrdersFunctionsRepository implements OrdersFunctionsRepositoryInterface
{
    private $localisation;

    public function __construct(LocalisationRepository $localisation)
    {
        $this->localisation = $localisation;
    }

    /**
     * Gets full function description
     *
     * @param string $func_name function name
     * @return mixed
     */
    public function get_function_description(string $func_name)
    {
        $description = OrderFunctionMeta::with('function')->whereHas('function', function ($query) use ($func_name){
            return $query->where('name', '=', $func_name);
        })->first();

        if (!empty($description)) {
            $description = $description->toArray();
        }
        return $description;
    }

    /**
     * Returns description with localisation
     *
     * @param array $description
     * @return array
     */
    public function get_with_localisation(array $description): array
    {
        $text = $this->localisation->getString($description['function']['name'].'_description');
        $description['description'] = empty($text) ? $description['description'] : $text;
        $name = $this->localisation->getString($description['function']['name']);
        $description['name'] = empty($name) ? $description['name'] : $name;
        return $description;
    }
}
