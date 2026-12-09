<?php namespace std\ui\grid\perPageSelector\controllers;

class Main extends \Controller
{
    public function __create()
    {
        $d = &$this->d('|');

        if ($items = $this->data('items')) {
            $d['items'] = $items;
        } else {
            if (!$this->_calledMethodIn('reload')) {
                $d['items'] = [5, 10, 15, 20, 25, 30, 50, 100];
            }
        }

        $this->dmap('|', 'items');
    }

    public function reload()
    {
        $this->jquery('|')->replace($this->view());
    }

    public function view()
    {
        $v = $this->v('|');

        $gridData = $this->s('^|');

        $v->assign([
                       'CONTENT' => $this->c('\std\ui select:view', [
                           'path'     => '>xhr:setPerPage|',
                           'items'    => $this->data('items'),
                           'combine'  => true,
                           'selected' => $gridData['pager']['per_page']
                       ])
                   ]);

        $this->css();

        return $v;
    }
}
