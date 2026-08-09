<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Product;
use App\Models\Banner;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    public function index()
    {
        $collections = Collection::all();
        $banners = Banner::where('is_active', true)->orderBy('sort_order', 'asc')->latest()->get();
        return response()->view('front.index', compact('collections', 'banners'))
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
    }

    public function catalogue(Request $request)
    {
        $query = Product::where('is_active', true);
        $currentCollection = null;

        if ($request->filled('collection')) {
            $colQuery = Collection::where('slug', $request->collection);
            if (is_numeric($request->collection)) {
                $colQuery->orWhere('id', $request->collection);
            }
            $currentCollection = $colQuery->first();

            if ($currentCollection) {
                $query->where('collection_id', $currentCollection->id);
            }
        }

        if ($request->filled('q')) {
            $searchTerm = trim($request->q);
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('description', 'like', '%' . $searchTerm . '%')
                  ->orWhereHas('collection', function($cQuery) use ($searchTerm) {
                      $cQuery->where('name', 'like', '%' . $searchTerm . '%')
                             ->orWhere('description', 'like', '%' . $searchTerm . '%');
                  });
            });
        }

        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'asc':
                    $query->orderBy('price', 'asc');
                    break;
                case 'desc':
                    $query->orderBy('price', 'desc');
                    break;
                case 'latest':
                default:
                    $query->latest();
                    break;
            }
        } else {
            $query->latest();
        }

        $products = $query->get();
        $collections = Collection::withCount(['products' => function ($q) {
            $q->where('is_active', true);
        }])->get();
        $allProductsCount = Product::where('is_active', true)->count();

        return response()->view('front.catalogue', compact('products', 'currentCollection', 'collections', 'allProductsCount'))
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
    }

    public function product($slug)
    {
        $product = Product::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $relatedProducts = Product::where('is_active', true)
                            ->where('id', '!=', $product->id)
                            ->where('collection_id', $product->collection_id)
                            ->take(4)
                            ->get();

        if ($relatedProducts->count() < 4) {
            $moreProducts = Product::where('is_active', true)
                                ->where('id', '!=', $product->id)
                                ->whereNotIn('id', $relatedProducts->pluck('id'))
                                ->take(4 - $relatedProducts->count())
                                ->get();
            $relatedProducts = $relatedProducts->merge($moreProducts);
        }

        return response()->view('front.product', compact('product', 'relatedProducts'))
            ->header('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
    }

    public function contact()
    {
        return view('front.contact');
    }

    public function bannerMedia($id)
    {
        $banner = Banner::findOrFail($id);
        $data = $banner->image_data;
        
        if (str_starts_with($data, 'data:')) {
            $parts = explode(',', $data);
            if (count($parts) == 2) {
                $meta = explode(';', $parts[0])[0];
                $mime = str_replace('data:', '', $meta);
                $fileData = base64_decode($parts[1]);
                
                return response($fileData, 200)
                    ->header('Content-Type', $mime)
                    ->header('Cache-Control', 'public, max-age=31536000, immutable');
            }
        }
        
        abort(404);
    }
}
