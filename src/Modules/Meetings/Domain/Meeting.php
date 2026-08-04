<?php

declare(strict_types=1);

namespace HMD\Modules\Meetings\Domain;

final class Meeting
{
    private ?int $id;
    private string $uuid;
    private string $name='';
    private string $company='';
    private int $companyLogoId=0;
    private string $templateId='';
    private bool $showInDirectory=true;
    private string $status='active';
    private string $startsAt='';
    private string $endsAt='';
    private array $roomIds=[];
    private array $displayIds=[];

    /* Smart QR */
    private string $smartQrToken='';
    private string $privacyLevel='public';

    public function __construct(?int $id=null,string $uuid=''){
        $this->id=$id;
        $this->uuid=$uuid;
    }

    public function id():?int{return $this->id;}
    public function uuid():string{return $this->uuid;}

    public function rename(string $name):self{$this->name=trim($name);return $this;}
    public function changeCompany(string $company):self{$this->company=trim($company);return $this;}
    public function changeCompanyLogo(int $id):self{$this->companyLogoId=max(0,$id);return $this;}
    public function changeTemplate(string $id):self{$this->templateId=trim($id);return $this;}
    public function reschedule(string $start,string $end):self{$this->startsAt=$start;$this->endsAt=$end;return $this;}
    public function assignRooms(array $ids):self{$this->roomIds=array_values(array_unique(array_map('intval',$ids)));return $this;}
    public function assignDisplays(array $ids):self{$this->displayIds=array_values(array_unique(array_map('intval',$ids)));return $this;}
    public function publishInDirectory(bool $enabled):self{$this->showInDirectory=$enabled;return $this;}
    public function activate():self{$this->status='active';return $this;}
    public function archive():self{$this->status='archived';return $this;}
    public function isActive():bool{return $this->status==='active';}

    public function setSmartQrToken(string $token):self{
        $this->smartQrToken=trim($token);
        return $this;
    }

    public function smartQrToken():string{
        return $this->smartQrToken;
    }

    public function setPrivacyLevel(string $level):self{
        $this->privacyLevel=trim($level);
        return $this;
    }

    public function privacyLevel():string{
        return $this->privacyLevel;
    }
}
