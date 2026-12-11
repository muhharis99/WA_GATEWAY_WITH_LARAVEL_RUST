<?php
namespace App\Http\Controllers;
use App\Models\MessageLog;
use App\Models\WhatsAppSession;
use Illuminate\View\View;
class DashboardController extends Controller{
 public function index():View{return view('dashboard',[
  'sessionCount'=>WhatsAppSession::count(),'connectedCount'=>WhatsAppSession::where('status','connected')->count(),
  'messageCount'=>MessageLog::count(),'sentCount'=>MessageLog::where('status','sent')->count(),
  'sessions'=>WhatsAppSession::latest()->limit(8)->get(),'messages'=>MessageLog::with('session')->latest()->limit(8)->get(),
 ]);}
 public function sessions():View{return view('sessions.index',['sessions'=>WhatsAppSession::latest()->get()]);}
 public function messages():View{return view('messages.index',['sessions'=>WhatsAppSession::orderBy('name')->get(),'messages'=>MessageLog::with('session')->latest()->paginate(20)]);}
}