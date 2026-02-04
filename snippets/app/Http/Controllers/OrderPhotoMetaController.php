<?php

namespace App\Http\Controllers;

use App\Models\OrderPhotoMeta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrderPhotoMetaController extends Controller
{
    protected $parentModel;

    public function __construct()
    {
        $this->parentModel = new OrderPhotoMeta();
    }


    public function convert_meta_value_to_json($options, &$output) {

        $queryMeta = OrderPhotoMeta::where('meta_name', 'like', 'additional_services_faces');
        if (!$options['force']) {
            $queryMeta->whereNull('meta_value_json');
        }
        $metaAll = $queryMeta->get();

        print("Total records to be processed: ".count($metaAll) );
        $output->newline();
        $bar = $output->createProgressBar(count($metaAll));
        $bar->start();

        foreach ($metaAll as $meta) {
            if ($meta->meta_value) {
                $value = unserialize($meta->meta_value);
                if (is_array($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                    if (!$options['test']) {
                        $meta->update(['meta_value_json' => $value]);
                    }
                }
            }
            $bar->advance();
        }
        $bar->finish();
    }


    /**
     * Get order's photo meta by order_id
     *
     *
     * @param Request $request
     * @return JsonResponse
     * @throws ValidationException
     */
    public function get(Request $request): JsonResponse
    {
        $validated = $this->validate($request,$this->rules_get());

        if (empty($validated)) {
            return response()->json(['message'=>'order_id is required'],403);
        } elseif(is_object($validated)) {
            return $validated;
        }

        if (isset($validated['order_id'])) {
            $meta = $this->parentModel::where('ID_client','=',$validated['order_id'])->get()->all();
        }

        if(empty($basicOrder)) {
            return response()->json(['message'=>'Order/s by your request not found'],404);
        } else {
            return response()->json([$meta->toArray()],200);
        }

    }

    /**
     * Validate and save order in basic_orders table
     *
     * @param Request $request
     * @return JsonResponse|void
     * @throws ValidationException
     */
    public function store(Request $request) {
        $validated = $this->validate($request,$this->rules_store());
        if (is_object($validated)) {
            return $validated;
        } else {
            $meta = $this->parentModel->where('order_id',$validated['order_id'])->where('meta_name','LIKE',$validated['meta_name'])->get()->first();
            if (empty($meta)) {
                $validated['created_at']=now();
                $this->create($validated);
            } else {
                $validated['updated_at']=now();
                $this->update($validated, $meta);
            }
            return response()->json(['message'=>'Stored succcessfully.','data'=>$validated],200);
        }
    }

    protected function create(array $validated) {
        $this->parentModel->insert($validated);
    }

    protected function update(array $validated, object $meta) {
        unset($validated['order_id']);
        $meta->update($validated);
    }


    /**
     * Validator for basic orders
     *
     * @param Request $request
     * @param array $rules
     * @param array $messages
     * @param array $customAttributes
     * @return array|JsonResponse
     * @throws ValidationException
     */
    public function validate(Request $request, array $rules, array $messages = [], array $customAttributes = [])
    {
        $validator = Validator::make($request->all(),$rules);
        $messages = $validator->errors()->messages();
        if(!empty($messages)) {
            return response()->json(['message'=>$messages],403);
        } else {
            return $validator->validated();
        }
    }

    public static function formatAsFields(Collection $orderPhotoMeta) {
        if ($orderPhotoMeta->isEmpty()) {
            return array();
        }
        $fields = array();
        foreach ($orderPhotoMeta as $item){
            $name = $item->meta_name;
            if ($name === 'additional_services'||$name === 'additional_services_faces') {
                try {
                    $value = unserialize($item->meta_value);
                } catch (\Throwable $e) {
                    $value = null;
                }
            } else {
                $value = $item->meta_value;
            }
            $fields[$name] = $value;
        }

        return $fields;
    }

    /**
     * Validation rules for store order
     *
     * @return array
     */
    private function rules_store(){
        return [
            'order_id' => ['required','numeric'],
            'meta_name'=>['string'],
            'meta_value'=>[],
            'meta_value_json'=>['nullable', 'json'],
        ];
    }

    /**
     * Validation rules for getting order
     *
     * @return array
     */
    private function rules_get(){
        return [
            'order_id' => ['numeric'],
        ];
    }
}
