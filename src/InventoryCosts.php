<?php
namespace FAAPI;

$path_to_root = "../..";

include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_trans_db.inc");

class InventoryCosts
{
    /**
     * @SWG\Get(
     *   path="/itemcosts/{id}",
     *   summary="Get the unit cost of an inventory item",
     *   description="The unit cost is the item's material_cost. For an unknown stock id unit_cost is false.",
     *   tags={"itemcosts"},
     *   operationId="getItemCost",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="Stock id of the item",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="string"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(
     *       type="object",
     *       @SWG\Property(property="stock_id", type="string", example="ITEM1"),
     *       @SWG\Property(property="unit_cost", type="number", example="1")
     *     )
     *   ),
     *   deprecated=false
     * )
     */
    public function getById($rest, $id)
    {
        $cost = get_unit_cost($id);
        api_success_response(json_encode(array('stock_id' => $id, 'unit_cost' => $cost)));
    }
    /**
     * @SWG\Put(
     *   path="/itemcosts/{id}",
     *   summary="Update the standard cost of an inventory item",
     *   description="Posts a cost update through FrontAccounting's stock_cost_update(), which also writes the GL adjustment for stock on hand. The stock id is not checked: an unknown one is also answered with 200.",
     *   tags={"itemcosts"},
     *   operationId="updateItemCost",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="Stock id of the item",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="string"
     *   ),
     *   @SWG\Parameter(name="material_cost", in="formData", type="number", required=true),
     *   @SWG\Parameter(name="labour_cost", in="formData", type="number", required=true),
     *   @SWG\Parameter(name="overhead_cost", in="formData", type="number", required=true),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(
     *       type="object",
     *       @SWG\Property(property="stock_id", type="string", example="ITEM1")
     *     )
     *   ),
     *   deprecated=false
     * )
     */
    public function put($rest, $id)
    {
        $req = $rest->request();
        $info = $req->post();

        $old_cost = get_unit_cost($id);

        $update_no = stock_cost_update(
            $id,
            $info['material_cost'],
            $info['labour_cost'],
            $info['overhead_cost'],
            $old_cost,
            '', // Ref lines
            ''  // Memo
        );

        api_success_response(json_encode(array('stock_id' => $id)));
    }
}
