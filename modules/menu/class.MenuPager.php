<?php
  
/**
	 * MenuPager
	 * 
	 * @package 
	 * @author Administrator
	 * @copyright Copyright (c) 2006
	 * @version $Id: class.MenuPager.php,v 1.2 2007/06/30 14:13:44 redlinesoft Exp $
	 * @access public
	 **/
	class MenuPager extends ADODB_Pager {

        function __construct(&$db, $sql, $id = 'adodb', $showPageLinks = false) {
            parent::__construct($db, $sql, $id, $showPageLinks);
            $this->page = _PAGE;
        }
		
		function RenderLayout($header,$grid,$footer,$attributes='')
		{
			echo "<table width=\"100%\" ><tr><td>",
				 "</td></tr><tr><td>",
					$grid,
				"</td></tr><tr><td>",
					$footer," ",$header,
				"</td></tr></table>";
		}
		
        private function menuPageUrl($page)
        {
            $params = array('modname' => 'menu');
            if (isset($_REQUEST['mf']) && is_string($_REQUEST['mf']) && $_REQUEST['mf'] !== '') {
                $params['mf'] = $_REQUEST['mf'];
            }
            $params[$this->id . '_next_page'] = (int) $page;
            $url = $_SERVER['PHP_SELF'] . '?' . http_build_query($params, '', '&');
            return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        }

        private function renderMenuLink($label, $page)
        {
            if ($page === null) {
                echo $label;
            } else {
                echo '<a href="', $this->menuPageUrl($page), '">', $label, '</a>';
            }
            echo ' &nbsp; ';
        }

        function Render_First($anchor=true)
        {
            $this->renderMenuLink($this->first, $anchor ? 1 : null);
        }

        function render_next($anchor=true)
        {
            $this->renderMenuLink($this->next, $anchor ? $this->rs->AbsolutePage() + 1 : null);
        }

        function render_last($anchor=true)
        {
            if (!$this->db->pageExecuteCountRows) return;
            $this->renderMenuLink($this->last, $anchor ? $this->rs->LastPageNo() : null);
        }

        function render_prev($anchor=true)
        {
            $this->renderMenuLink($this->prev, $anchor ? $this->rs->AbsolutePage() - 1 : null);
        }

		//--------------------------------------------------------
		// Simply rendering of grid. You should override this for
		// better control over the format of the grid
		//
		// We use output buffering to keep code clean and readable.
		function RenderGrid()
		{
			//global $gSQLBlockRows; // used by rs2html to indicate how many rows to display
			//include_once(ADODB_DIR.'/tohtml.inc.php');
			ob_start();
			$gSQLBlockRows = $this->rows;
			//rs2html($this->rs,$this->gridAttributes,$this->gridHeader,$this->htmlSpecialChars);
			$mod_lanai=new Menu();
			?>
			<script language="javascript" type="text/javascript"> 
		
			function selectall(obj) { 
				var checkBoxes = document.getElementsByTagName('input'); 
				for (i = 0; i < checkBoxes.length; i++) { 
					if (obj.checked == true) { 
						checkBoxes[i].checked = true; // this checks all the boxes 
					} else { 
						checkBoxes[i].checked = false; // this unchecks all the boxes 
					} 
				} 
			} 
			function prepareActiveToggle(id, value) {
				document.getElementById("menu-list-form").ac.value = 'active';
				document.getElementById('single-mid').value = id;
				document.getElementById('single-v').value = value;
				return true;
			}
			
			</script> 
			<form id="menu-list-form" name="form" method="post" action="<?=$_SERVER['PHP_SELF']?>">
			<input type="hidden" name="modname" value="menu">
			<input type="hidden" name="mf" value="mnuedit">
			<input type="hidden" name="ac" value="">
			<input type="hidden" name="mid" id="single-mid" value="">
			<input type="hidden" name="v" id="single-v" value="">
			<?php global $sys_lanai; $sys_lanai->renderCsrfField('menu'); ?>
			<table cellpadding="3" cellspacing="1" width="100%">
			<tr>
				<th class="tblRowSolidTopDown"  align="center"><input type="checkbox" value="select_all" onclick="selectall(this);" class="radioButton" /></th>
				<th class="tblRowSolidTopDown" width="50%"><?=_MENU_TITLE; ?></th>
				<th class="tblRowSolidTopDown" width="10%"><?=_MENU_PARENT; ?></th>
				<th class="tblRowSolidTopDown" width="10%"><?=_MENU_TYPE; ?></th>
				<th class="tblRowSolidTopDown"><?=_WEIGHT; ?></th>
				<th class="tblRowSolidTopDown"><?=_ORDER; ?></th>
				<th class="tblRowSolidTopDown"><?=_ACTIVE; ?></th>
				<th class="tblRowSolidTopDown"><?=_EDIT; ?></th>
			</tr>
			<?php
			$rownum=1;
			while(!$this->rs->EOF){			
			?>
			<tr>
				<td class="tblRowDash" align="center">
					<input type="checkbox" name="mid[]"  value="<?=$this->rs->fields['mnuId']; ?>"  class="radioButton" />
				</td>
				<td class="tblRowDash">
					<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/file.gif" border="0" align="absmiddle">
					<?=$this->rs->fields['mnuTitle']; ?>
				</td>
				<td class="tblRowDash">				
					<?php 
						$rs=$mod_lanai->getMenuById($this->rs->fields['mnuParentId']); 
						if (($rs->recordcount())>0) {
						    ?><?=$rs->fields['mnuTitle']; ?><?php
						} else {
						    ?><?=_MENU_NONE; ?><?php
						}
					?>					
				</td>
				<td class="tblRowDash" align="center">				
					<?=strtoupper($this->rs->fields['mnuType']); ?>
				</td>
				<td class="tblRowDash" align="center">				
					<input type="text" name="mnuOrder[]" value="<?=$this->rs->fields['mnuOrder']; ?>" size="1" maxlength="2" >
					<input type="hidden" name="mnuOrderId[]" value="<?=$this->rs->fields['mnuId']; ?>">
				</td>
				<td class="tblRowDash">				
				<?php
					if ($rownum==1) {
					    ?>
						<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/space.gif" width="22" border="0" align="absmiddle">
						</a>
						<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>&mf=mnuedit&ac=order&v=dn&mid=<?=$this->rs->fields['mnuId']; ?>">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/downarrow.gif" border="0" align="absmiddle">
						</a>
						<?php
					} else if ($rownum==$this->rs->recordcount()) {
					    ?>
						<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>&mf=mnuedit&ac=order&v=up&mid=<?=$this->rs->fields['mnuId']; ?>">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/uparrow.gif" width="22" border="0" align="absmiddle">
						</a>
						<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/space.gif" border="0" align="absmiddle">
						</a>
						<?php
					} else {
						?>
						<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>&mf=mnuedit&ac=order&v=up&mid=<?=$this->rs->fields['mnuId']; ?>">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/uparrow.gif" width="22" border="0" align="absmiddle">
						</a>
						<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>&mf=mnuedit&ac=order&v=dn&mid=<?=$this->rs->fields['mnuId']; ?>">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/downarrow.gif" border="0" align="absmiddle">
						</a>
						<?php
					}
				?>	
				</td>				
				<td class="tblRowDash" align="center">
				<?php
					if ($this->rs->fields['mnuActive']=='y') {
					    ?>
						<button type="submit" onclick="return prepareActiveToggle('<?=$this->rs->fields['mnuId']; ?>','n');" style="border:0;background:none;padding:0;cursor:pointer;">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/ok.gif" border="0" align="absmiddle">
						</button>
						<?php
					} else {
						?>
						<button type="submit" onclick="return prepareActiveToggle('<?=$this->rs->fields['mnuId']; ?>','y');" style="border:0;background:none;padding:0;cursor:pointer;">
						<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/cancel.gif" border="0" align="absmiddle">
						</button>
						<?php
					}
				?>					
				</td>
				<td class="tblRowDash" align="center">
					<?php
						if ($this->rs->fields['mnuType']=="l") {
						    $link="&m=l";
						} else if ($this->rs->fields['mnuType']=="m") {
						    $link="&m=m";
						} else if ($this->rs->fields['mnuType']=="c") {
						    $link="&m=c";
						}
					?>
					<a href="<?=$_SERVER['PHP_SELF']."?modname=".$_REQUEST['modname']; ?>&mf=mnueditform&mid=<?=$this->rs->fields['mnuId']; ?>&conId=<?=$this->rs->fields['conId']; ?><?=$link; ?>">
					<img src="theme/<?=$mod_lanai->cfg['theme'];?>/images/edit.gif" border="0" align="absmiddle">
					</a>
				</td>				
			</tr>
			<?php
				$rownum++;
				$this->rs->movenext();
			} // while{
			?></table></form><?php
			$s = ob_get_contents();
			ob_end_clean();
			return $s;
		}
		
	}
  
?>