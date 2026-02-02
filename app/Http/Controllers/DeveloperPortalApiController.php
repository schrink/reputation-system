<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DeveloperPortalService;
use Illuminate\Http\JsonResponse;

/**
 * API for the new developer portal frontend.
 * Returns data in the same shape as the json-server mock (db.json).
 */
class DeveloperPortalApiController extends Controller
{
    public function __construct(
        private DeveloperPortalService $developerPortalService
    ) {}

    /**
     * Full payload: posts, learn, network, ecosystem (same as db.json root).
     */
    public function index(): JsonResponse
    {
        return response()->json($this->developerPortalService->getFullPayload());
    }

    /**
     * List all posts (type "post" and "post-group"). Matches GET /posts from json-server.
     */
    public function posts(): JsonResponse
    {
        return response()->json($this->developerPortalService->getPosts());
    }

    /**
     * Single post by id (slug). Matches GET /posts/:id from json-server.
     */
    public function showPost(string $id): JsonResponse
    {
        $post = $this->developerPortalService->getPostById($id);
        if ($post === null) {
            return response()->json(['error' => 'Not found'], 404);
        }
        return response()->json($post);
    }

    /**
     * Learn navigation tree. Matches GET /learn from json-server.
     */
    public function learn(): JsonResponse
    {
        return response()->json($this->developerPortalService->getLearn());
    }

    /**
     * Network navigation tree. Matches GET /network from json-server.
     */
    public function network(): JsonResponse
    {
        return response()->json($this->developerPortalService->getNetwork());
    }

    /**
     * Ecosystem navigation tree. Matches GET /ecosystem from json-server.
     */
    public function ecosystem(): JsonResponse
    {
        return response()->json($this->developerPortalService->getEcosystem());
    }

    /**
     * Build navigation tree (for builders/developers). Matches GET /build from json-server.
     */
    public function build(): JsonResponse
    {
        return response()->json($this->developerPortalService->getBuild());
    }
}
