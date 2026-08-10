<?php
namespace App\Controllers;
use App\Core\Controller;use App\Core\Session;use App\Models\DashboardAnalytics;
class DashboardAnalyticsController extends Controller
{
 public function indexAction(): void
 {
  $this->requireAccess('dashboard_analytics','view'); $m=new DashboardAnalytics();
  if(isset($_GET['snapshot'])){ $this->requireAccess('dashboard_analytics','create'); $m->saveSnapshot((int)Session::get('user_id')); Session::flash('flash_success','Analytics snapshot saved.'); $this->redirect('dashboard_analytics'); }
  $this->render('dashboard_analytics/index',['pageTitle'=>'Dashboard Analytics','summary'=>$m->summary(),'deviationTrend'=>$m->deviationTrend(),'capaStatus'=>$m->capaByStatus(),'stockRisk'=>$m->stockRisk(),'trainingStatus'=>$m->trainingByStatus(),'vatPeriod'=>$m->vatByPeriod(),'snapshots'=>$m->snapshots()]);
 }
}
