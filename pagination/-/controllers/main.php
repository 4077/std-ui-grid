<?php namespace std\ui\grid\pagination\controllers;

class Main extends \Controller
{
    public function reload()
    {
        $this->jquery('|')->replace($this->view());
    }

    public function view()
    {
        $v = $this->v('|');

        $v->assign([
                       'PER_PAGE_SELECTOR' => $this->c('\std\ui\grid\perPageSelector~:view|', $this->data('per_page_selector')),
                       'PAGINATOR'         => $this->c('\std\ui\grid\paginator~:view|', $this->data('paginator'))
                   ]);

        $this->css();

        return $v;
    }
}
