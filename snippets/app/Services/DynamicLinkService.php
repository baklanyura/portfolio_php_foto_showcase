<?php

namespace App\Services;
use App\Models\BalanceHistoryAirTable;
use App\Models\ClientsAirTable;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Http\JsonResponse;

/**
 * Service for generating Firebase dynamic links
 */
class DynamicLinkService
{
    /**
     * @var string Address of Firebase api
     */
    protected $api_url;

    /**
     * @var string api key
     */
    protected $api_key;

    /**
     * @var string domain for dynamic link
     */
    protected $domain;

    /**
     * @var string IOS aap
     */
    protected $ios_app;

    /**
     * @var string Android aap
     */
    protected $android_app;

    /**
     * @var string comment in the balance table for the one who shared the link
     */
    protected $shared_comment = 'share link bonus';

    /**
     * @var string comment in the balance table for the one who followed the link
     */
    protected $followed_comment = 'share link bonus';

    protected $orderService;

    public function __construct()
    {
        $this->api_key = env('DYNAMIC_LINK_API_KEY');
        $this->api_url = env('DYNAMIC_LINK_API_URL');
        $this->domain = env('DYNAMIC_LINK_DOMAIN');
        $this->ios_app = env('IOS_BUNDLE_ID');
        $this->android_app = env('GOOGLE_APP_NAME');
        $this->orderService = new OrderService();
    }

    /**
     * Generate id for client's permanent dynamic link
     *
     * @param ClientsAirTable $clients_air_table
     * @return string dynamic linc id
     */
    public function generate_link_id(ClientsAirTable $clients_air_table): string
    {
        $id_os_version = $clients_air_table->id_os_version ?? '';
        $id_app_version = $clients_air_table->id_app_version ?? '';
        $ID_phone_location = $clients_air_table->ID_phone_location ?? '';
        $id_phone = $clients_air_table->id_phone ?? '';

        return md5(
            $clients_air_table->ID_client . $id_os_version . $id_app_version . $ID_phone_location .
            $id_phone . time()
        );
    }

    /**
     * Creates dynamic link
     * @param array $params url params
     * @return string
     * @throws GuzzleException
     */
    public function create_dynamic_link(array $params): string
    {
        $body = $this->create_request_body($params);
        return $this->get_dynamic_linc($body);
    }

    /**
     * Receive dynamic link from Firebase
     * @param array $body body of request to FireBase
     * @return string dynamic link
     * @throws GuzzleException
     */
    public function get_dynamic_linc(array $body): string
    {
        $url = $this->api_url . "?key=" . $this->api_key;
        $request = new Request('POST', $url);
        $client = new Client();
        $response = $client->send($request, ['json' => $body]);
        return json_decode((string)$response->getBody())->shortLink;
    }

    /**
     * Create body for request which generated dynamic link
     * @param array $params url params
     * @return array body of request
     */
    protected function create_request_body(array $params): array
    {
        $link = $this->domain . '?';
        $index = 1;

        foreach ($params as $param => $value) {
            $link .= $param . '=' . $value;

            if ($index < count($params)) {
                $link .= '&';
               $index++;
            }

        }

        return [
            "dynamicLinkInfo" => [
              "domainUriPrefix" => $this->domain,
              "link" => $link,
              "androidInfo" => ["androidPackageName" => $this->android_app],
              "iosInfo" => ["iosBundleId" => $this->ios_app]
          ],
          "suffix" => [
              "option" => "UNGUESSABLE"
          ]
        ];
    }

    /**
     * Gets referral client's history
     *
     * @param string $ID_client
     * @return JsonResponse
     */
    function get_client_history(string $ID_client): JsonResponse
    {
        $history = BalanceHistoryAirTable::where([['ID_client', $ID_client], ['transaction_type', 'plus'], ['comments', 'LIKE', $this->shared_comment]])
            ->select(['Date', 'app_client_balance'])
            ->orderBy('Date', 'desc')
            ->get();

        if ($history->count() === 0) {
            $msg = 'There are no bonuses within the referral program';
            return response()->json(['status' => 'error', 'error_code' => 7, 'error' => $msg], 404);
        }

        try {
            $history = $history->each(function ($item, $key) {
                $item['Date'] = date("d.m.Y", strtotime($item['Date']));
            })->toArray();
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'error_code' => 9, 'error' => 'Error during generating referral history'],
                500);
        }

        return response()->json($history, 200);
    }
}
