<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    //
    public function index(){
        return view('home');
    }
    public function about(){
        return view('about');
    }

    public function create(){
        return view('createContact');
    }
    public function store(Request $request){
        $name=$request->name;
        $email=$request->email;
        $comment=$request->comment;
        return view('getContact',compact('name','email','comment'));
    }



    public function category($categ='Informatique'){
        // return view('category',compact('categ'));
        return view('category')->with(['categorie'=>$categ]);
    }

    public function user($id){
        return view('user',['user_id'=>$id]);
    }

    public function article($title,$comment){
        return view('article',compact('title','comment'));
    }

    public function moyenne()
    {
        $notes = [17, 15, 9, 12];
        return view('notes', compact('notes'));
    }

    public function ProductList(){
        $products=Product::with('category')->latest()->paginate(10);
        return view('products.index', compact('products'));
    }

    public function ProductDetail(Product $product){
        return view('products.show', compact('product'));
    }


}
