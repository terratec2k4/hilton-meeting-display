<?php

declare(strict_types=1);
namespace HMD\Modules\Meetings\Application;
use HMD\Modules\Meetings\MeetingRepository;
final class MeetingService{public function getAllRaw():array{return MeetingRepository::all();} public function findRaw(int $id):?array{return MeetingRepository::find($id);} }
