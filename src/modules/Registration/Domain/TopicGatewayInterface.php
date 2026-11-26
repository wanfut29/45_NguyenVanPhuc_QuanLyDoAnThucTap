<?php

declare(strict_types=1);

namespace SmartThesis\Modules\Registration\Domain;

interface TopicGatewayInterface
{
    /** @return array{id:int,lecturer_id:int,max_slots:int,is_open:bool,is_thesis:bool,is_course_project?:bool,type?:string,course_id?:?int,section_id?:?int,binding_color:?string}|null */
    public function findTopic(int $topicId): ?array;
}
