<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Banner\CreateBannerRequest;
use App\Http\Requests\Panel\Banner\UpdateBannerRequest;
use App\Repositories\Eloquents\BannerEloquent;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    private $banner;

    /**
     * @param \App\Repositories\Eloquents\BannerEloquent $bannerEloquent
     */
    public function __construct(BannerEloquent $bannerEloquent)
    {
        $this->banner = $bannerEloquent;
    }

    public function index(Request $request)
    {
        return $this->banner->anyData($request->all());
    }

    public function show($id)
    {
        return $this->banner->show($id);
    }

    public function store(CreateBannerRequest $request)
    {
        return $this->banner->create($request);
    }

    public function update(UpdateBannerRequest $request, $id)
    {
        return $this->banner->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->banner->delete($id);
    }
}
