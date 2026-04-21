<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Log; // console.log ka mutabadil
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary; // Cloudinary package

class ProductController extends Controller
{
    // 1. Add Product (Create)
    public function addProduct(Request $request)
    {
        try {
            Log::info("Incoming product data:", $request->all());

            // Cloudinary Images Upload Logic
            $imagesUrl = [];
            for ($i = 1; $i <= 4; $i++) {
                $imageKey = 'image' . $i;
                if ($request->hasFile($imageKey)) {
                    // Laravel mein Cloudinary par upload karna 1 line ka kaam hai
                    $uploadedFileUrl = Cloudinary::upload($request->file($imageKey)->getRealPath())->getSecurePath();
                    $imagesUrl[] = $uploadedFileUrl;
                }
            }

            Log::info("Uploaded Images:", $imagesUrl);

            // FormData hamesha strings bhejta hai, isliye json_decode zaroori hai
            $sizes = $request->sizes ? json_decode(str_replace("'", '"', $request->sizes), true) : [];
            $colors = $request->colors ? json_decode($request->colors, true) : [];

            // MongoDB (new Product) ki jagah Laravel Eloquent (Product::create)
            $product = Product::create([
                'name' => $request->name,
                'description' => $request->description,
                'category' => $request->category,
                'price' => (float) $request->price,
                'discount_price' => $request->discountPrice > 0 ? (float) $request->discountPrice : 0,
                'sub_category' => $request->subCategory,
                'best_seller' => $request->bestseller === 'true' ? true : false,
                'sizes' => $sizes,
                'colors' => $colors,
                'images' => $imagesUrl,
            ]);

            Log::info("Product Added Successfully", ['product_id' => $product->id]);

            return response()->json(['success' => true, 'message' => 'Product Added']);

        } catch (\Exception $error) {
            Log::error("Error in addProduct: " . $error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 2. List Products (Read All)
    public function listProducts()
    {
        try {
            // Mongoose: productModel.find({})
            // Laravel: Product::all()
            $products = Product::all();
            
            return response()->json(['success' => true, 'products' => $products]);
        } catch (\Exception $error) {
            Log::error($error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 3. Remove Product (Delete)
    public function removeProduct(Request $request)
    {
        try {
            // Mongoose: findByIdAndDelete()
            // Laravel: destroy()
            Product::destroy($request->id);
            
            return response()->json(['success' => true, 'message' => 'Product Removed']);
        } catch (\Exception $error) {
            Log::error($error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 4. Update Product (Update)
    public function updateProduct(Request $request)
    {
        try {
            $product = Product::find($request->id);

            if (!$product) {
                return response()->json(['success' => false, 'message' => 'Product not found']);
            }

            // $request->only() sirf unhi fields ko pakrega jo frontend se aayengi
            $updatedData = $request->only(['name', 'price', 'category', 'colors']);
            
            // Database field name snake_case mein hai
            if ($request->discountPrice) {
                $updatedData['discount_price'] = $request->discountPrice;
            }

            $product->update($updatedData);

            return response()->json([
                'success' => true, 
                'message' => 'Product updated successfully', 
                'product' => $product
            ]);
        } catch (\Exception $error) {
            Log::error($error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 5. Single Product (Read One)
    public function singleProduct(Request $request)
    {
        try {
            $product = Product::find($request->productId);

            return response()->json(['success' => true, 'product' => $product]);
        } catch (\Exception $error) {
            Log::error($error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 6. Add Product Review
    public function addProductReview(Request $request)
    {
        // NOTE: SQL/Laravel mein hum reviews ko isi table mein thoonsne (push) ke bajaye 
        // ek alag 'reviews' table banayenge. Yeh function hum tab mukammal karenge 
        // jab hum User aur Review ke models banayenge! Abhi ke liye iska dhancha bana diya hai.
        return response()->json(['success' => false, 'message' => 'Reviews functionality coming soon!']);
    }
}
