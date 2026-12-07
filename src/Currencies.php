<?php
namespace FAAPI;

$path_to_root = "../..";

include_once($path_to_root . "/gl/includes/db/gl_db_currencies.inc");
include_once($path_to_root . "/includes/banking.inc");

/**
 * @SWG\Definition(
 *   definition="Currency",
 *   type="object",
 *   description="A currency",
 *   @SWG\Property(property="curr_abrev", type="string", example="USD",
 *     description="Currency code, used as the id"
 *   ),
 *   @SWG\Property(property="currency", type="string", example="US Dollars"),
 *   @SWG\Property(property="curr_symbol", type="string", example="$"),
 *   @SWG\Property(property="country", type="string", example="United States"),
 *   @SWG\Property(property="hundreds_name", type="string", example="Cents",
 *     description="Name of the fractional unit"
 *   )
 * )
 */
class Currencies
{
    /**
     * @SWG\Get(
     *   path="/currencies",
     *   summary="List active currencies",
     *   description="Paged by RESULTS_PER_PAGE (2, set in index.php). Without page, the first page is returned.",
     *   tags={"currencies"},
     *   operationId="listCurrencies",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="1-based page number, defaults to 1",
     *     in="query",
     *     name="page",
     *     required=false,
     *     type="integer"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(
     *       type="array",
     *       @SWG\Items(ref="#/definitions/Currency")
     *     )
     *   ),
     *   deprecated=false
     * )
     */
    public function get($rest)
    {
        $req = $rest->request();

        $page = $req->get("page");

        if ($page == null) {
            $this->currencies_all();
        } else {
            // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
            $from = -- $page * RESULTS_PER_PAGE;
            $this->currencies_all($from);
        }
    }

    /**
     * @SWG\Get(
     *   path="/currencies/{id}",
     *   summary="Get currency by code",
     *   description="Returns every column of the currency, including auto_update and inactive, each also repeated under its numeric column index. An unknown code returns an empty array.",
     *   tags={"currencies"},
     *   operationId="getCurrency",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="Currency code",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="string"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(ref="#/definitions/Currency")
     *   ),
     *   deprecated=false
     * )
     */
    public function getById($rest, $id)
    {
        $curr = get_currency($id);
        if (! $curr) {
            $curr = array();
        }
        api_success_response(json_encode($curr));
    }

    /**
     * @SWG\Get(
     *   path="/exrates/{curr_abrev}",
     *   summary="Get the latest exchange rate on or before today",
     *   description="Legacy route, kept for existing callers. Use /exchangerates/{currency}/current instead. When no rate is stored on or before today, rate is 0 and date is today.",
     *   tags={"currencies"},
     *   operationId="getLastExchangeRate",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="Currency code",
     *     in="path",
     *     name="curr_abrev",
     *     required=true,
     *     type="string"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(
     *       type="object",
     *       @SWG\Property(property="curr_abrev", type="string", example="EUR"),
     *       @SWG\Property(property="rate", type="number", example="1.1",
     *         description="Buy rate"
     *       ),
     *       @SWG\Property(property="date", type="string", example="2018-06-22",
     *         description="ISO8601 date of the rate"
     *       )
     *     )
     *   ),
     *   deprecated=true
     * )
     */
    public function getLastExchangeRate($rest, $currencyCode)
    {
        $date = date2sql(Today());

        $sql = "SELECT rate_buy, max(date_) as date_ FROM "
            . TB_PREF . "exchange_rates WHERE curr_code = " . db_escape($currencyCode)
            . " AND date_ <= '$date' GROUP BY rate_buy ORDER BY date_ Desc LIMIT 1";

        $result = db_query($sql, "could not query exchange rates");

        if (db_num_rows($result) == 0) {
            // no stored exchange rate, just return 0
            api_success_response(json_encode(array(
                'curr_abrev' => $currencyCode,
                'rate' => 0,
                'date' => $date
            )));
            return;
        }

        $myrow = db_fetch_row($result);

        api_success_response(json_encode(array(
            'curr_abrev' => $currencyCode,
            'rate' => $myrow[0],
            'date' => $myrow[1]
        )));
    }

    private function currencies_all($from = null)
    {
        if ($from == null) {
            $from = 0;
        }

        $sql = "SELECT * FROM " . TB_PREF . "currencies WHERE !inactive LIMIT " . $from . ", " . RESULTS_PER_PAGE;

        $query = db_query($sql, "error");

        $info = array();

        while ($data = db_fetch($query, "error")) {
            $info[] = array(
                'curr_abrev' => $data['curr_abrev'],
                'currency' => $data['currency'],
                'curr_symbol' => $data['curr_symbol'],
                'country' => $data['country'],
                'hundreds_name' => $data['hundreds_name']
            );
        }

        api_success_response(json_encode($info));
    }
}
