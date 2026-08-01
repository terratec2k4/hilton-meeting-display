<?php
namespace HMD\Modules\Rooms;

defined('ABSPATH') || exit;

final class RoomRepository
{
    private string $table;

    public function __construct()
    {
        global $wpdb;
        $this->table = $wpdb->prefix . 'hmd_rooms';
    }

    public function getAll(): array
    {
        global $wpdb;
        $rows=$wpdb->get_results("SELECT * FROM {$this->table} ORDER BY name ASC", ARRAY_A) ?: [];
        foreach($rows as &$row){if(!array_key_exists('level',$row)||trim((string)$row['level'])==='')$row['level']=$this->level((int)$row['id'],(string)($row['location']??''));}unset($row);return $rows;
    }

    public function getById(int $id): ?array
    {
        global $wpdb;
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->table} WHERE id=%d", $id),
            ARRAY_A
        );
        if($result){if(!array_key_exists('level',$result)||trim((string)$result['level'])==='')$result['level']=$this->level((int)$result['id'],(string)($result['location']??''));}return $result ?: null;
    }

    public function create(array $data): int
    {
        global $wpdb;
        $wpdb->insert($this->table, $data);
        return (int) $wpdb->insert_id;
    }

    public function update(int $id, array $data): bool
    {
        global $wpdb;
        return (bool) $wpdb->update($this->table, $data, ['id'=>$id]);
    }

    public function level(int $id, string $location=''): string
    {
        $levels=get_option('hmd_room_levels_v1',[]);$level=is_array($levels)?trim((string)($levels[$id]??'')):'';
        return $level!==''?$level:$this->deriveLevel($location);
    }

    public function saveLevel(int $id,string $level): void
    {
        $levels=get_option('hmd_room_levels_v1',[]);if(!is_array($levels))$levels=[];
        $level=sanitize_text_field($level);if($level==='')unset($levels[$id]);else $levels[$id]=$level;
        update_option('hmd_room_levels_v1',$levels,false);
    }

    private function deriveLevel(string $location): string
    {
        $v=trim($location);if($v==='')return '';
        if(preg_match('/(?:level|planta|floor)\s*[-:]?\s*([a-z0-9]+)/iu',$v,$m))return 'Level '.strtoupper($m[1]);
        if(preg_match('/^\s*([12])\s*$/',$v,$m))return 'Level '.$m[1];
        return $v;
    }

    public function delete(int $id): bool
    {
        global $wpdb;
        return (bool) $wpdb->delete($this->table, ['id'=>$id]);
    }
}
