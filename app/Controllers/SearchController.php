<?php
namespace App\Controllers;
use App\Core\Controller;use App\Core\Session;use App\Models\Search;
class SearchController extends Controller
{
 public function indexAction(): void
 {
  $this->requireLogin();
  $m = new Search();
  $f = [
   'q' => trim($_GET['q'] ?? ''),
   'module' => trim($_GET['module'] ?? ''),
   'status' => trim($_GET['status'] ?? ''),
   'site_id' => (int)($_GET['site_id'] ?? 0) ?: '',
   'site' => trim($_GET['site'] ?? ''),
   'date_from' => trim($_GET['date_from'] ?? ''),
   'date_to' => trim($_GET['date_to'] ?? ''),
  ];
  $groups = $m->search($f, fn($slug) => $this->hasAccess($slug));
  $this->render('search/index', [
   'pageTitle' => 'Global Search',
   'f' => $f,
   'groups' => $groups,
   'modules' => Search::MODULES,
   'sites' => $m->siteProfiles(),
  ]);
 }
 public function suggestAction(): void { $this->requireLogin(); $m=new Search(); $q=trim($_GET['q']??''); $this->json($m->suggest($q,fn($slug)=>$this->hasAccess($slug))); }
 public function rebuildAction(): void { $this->requireRole('admin'); $m=new Search(); $n=$m->rebuild(); Session::flash('flash_success',"Search index rebuilt with {$n} records."); $this->redirect('search'); }
}
