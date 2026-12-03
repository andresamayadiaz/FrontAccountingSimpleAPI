<?php
namespace FAAPI;

$path_to_root = "../..";

include_once($path_to_root . "/taxes/db/tax_groups_db.inc");

/**
 * @SWG\Definition(
 *   definition="TaxGroup",
 *   type="object",
 *   description="A tax group, the set of tax types charged to a customer or supplier",
 *   @SWG\Property(property="id", type="integer", example="1"),
 *   @SWG\Property(property="name", type="string", example="Tax"),
 *   @SWG\Property(property="inactive", type="integer", example="0")
 * )
 */
class TaxGroups
{
    /**
     * @SWG\Get(
     *   path="/taxgroups",
     *   summary="List active tax groups",
     *   description="Paged by RESULTS_PER_PAGE (2, set in index.php). Without page, the first page is returned.",
     *   tags={"taxgroups"},
     *   operationId="listTaxGroups",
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
     *       @SWG\Items(ref="#/definitions/TaxGroup")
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
            $this->taxgroups_all();
        } else {
            // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
            $from = -- $page * RESULTS_PER_PAGE;
            $this->taxgroups_all($from);
        }
    }

    private function taxgroups_all($from = null)
    {
        if ($from == null) {
            $from = 0;
        }

        $sql = "SELECT * FROM " . TB_PREF . "tax_groups WHERE !inactive LIMIT " . $from . ", " . RESULTS_PER_PAGE;

        $query = db_query($sql, "error");

        $info = array();

        while ($data = db_fetch($query, "error")) {
            $info[] = array(
                'id' => $data['id'],
                'name' => $data['name'],
                'inactive' => $data['inactive']
            );
        }

        api_success_response(json_encode($info));
    }
}
