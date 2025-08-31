<?php

namespace App\Http\Resources\Api\Ranking;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RankingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // 단순 $this->resource->user 체크는 릴레이션이 로드되지 않은 경우 쿼리 발생 가능
        $hasUserRelation = isset($this->resource->relations['user']) || $this->resource->relationLoaded('user');

        $data = [
            'rank' => $this->rank ?? $this->current_rank ?? 0,
            'user_id' => $this->user_id,
        ];

        // 사용자 관련 정보 추가
        if ($hasUserRelation && $this->user) {
            $data['nickname'] = $this->user->nickname ?? '알 수 없음';
            $data['profile'] = $this->user->profile ?? null;
        }

        // 기간 정보 추가 (있는 경우)
        if (isset($this->period_type)) {
            $data['period_type'] = $this->period_type;
            $data['period_key'] = $this->period_key;
        }

        // 포인트 정보 추가
        if (isset($this->mission_points)) {
            $data['mission_points'] = (int) $this->mission_points;
            $data['quiz_points'] = (int) $this->quiz_points;
            $data['invitation_points'] = (int) $this->invitation_points;
        }

        // 전체 포인트는 항상 추가
        $data['total_points'] = isset($this->total_points)
            ? (int) $this->total_points
            : (int) ($this->resource->total_points ?? 0);

        // 랭킹 정보 추가 (있는 경우)
        if (isset($this->previous_rank) && isset($this->rank_change)) {
            $data['previous_rank'] = (int) $this->previous_rank;
            $data['rank_change'] = (int) $this->rank_change;
        }

        return $data;
    }
}
