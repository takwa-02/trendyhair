<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PermissionResource extends JsonResource
{
    /**
     * transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $childs = authAdmin()->getAllPermissions()->where("parent_id", $this->id)->where('in_menu', 1);
        $childs_obj = PermissionResource::collection($childs)->resolve();
        //        $url = "";
        //        try {
        //            $url = deleteAllBetween('http', config()->get('app.locale') . "/", route($this->link));
        //        } catch (\Exception $e) {
        //        }
        $arr = [
            'id' => $this->id,
            'title' => $this->name,
            'root' => $childs->first() ? true : false,
            'icon' => iconSVG($this->icon), // or can be 'flaticon-home' or any flaticon-*
            'page' => $this->link != '#' ? route($this->link) : '#',
            'bullet' => 'line',
            'permission' => $this->name,
            'link' => $this->link,
        ];

        if ($childs->first())
            $arr['submenu'] = $childs_obj;
        return $arr;
    }
}
