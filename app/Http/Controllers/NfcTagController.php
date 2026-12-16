<?php

namespace App\Http\Controllers;

use App\Models\NfcTag;
use App\Models\Site;
use App\Repositories\NfcTagsRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NfcTagController extends Controller
{
    protected $nfcTagsRepo;

    // Inject the repository via constructor
    public function __construct(NfcTagsRepository $nfcTagsRepo)
    {
        $this->nfcTagsRepo = $nfcTagsRepo;
    }

    public function index()
    {
        // Use the repository to get all NFC tags
        $nfcTags = $this->nfcTagsRepo->getAllNfcTags();

        return view('admin.nfc.index', compact('nfcTags'));
    }

    public function create()
    {
        $sites = Site::with('company')->where('status', true)->get();
        // Generate a random unique UID as a suggestion
        $suggestedUid = 'NFC-' . strtoupper(Str::random(10));
        return view('admin.nfc.create', compact('sites', 'suggestedUid'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'site_id' => 'required|exists:sites,id',
            'type'    => 'required|string|in:nfc,image,both',
            'uid'     => 'required_if:type,nfc,both|nullable|string|max:255|unique:nfc_tags,uid',
            'name'    => 'required|string|max:255',
            'status'  => 'required|boolean',
            'tour_pattern' => 'nullable|string|in:' . implode(',', array_keys(NfcTag::TOUR_PATTERNS)),
        ]);

        $this->nfcTagsRepo->createNfcTag($request);

        return redirect()->route('nfc.index')->with('success', 'NFC Tag created successfully.');
    }

    public function storeAjax(Request $request)
    {
        $request->validate([
            'site_id' => 'required|exists:sites,id',
            'type'    => 'required|string|in:nfc,image,both',
            'uid'     => 'required_if:type,nfc,both|nullable|string|max:255|unique:nfc_tags,uid',
            'name'    => 'required|string|max:255',
            'status'  => 'required|boolean',
            'tour_pattern' => 'nullable|string|in:' . implode(',', array_keys(NfcTag::TOUR_PATTERNS)),
        ]);

        $tag = $this->nfcTagsRepo->createNfcTag($request);
        $tag->load('site.company');

        return response()->json([
            'success' => true,
            'message' => 'NFC Tag created successfully.',
            'tag'     => $tag,
        ]);
    }

    public function edit($nfc_id)
    {
        $nfcTag = $this->nfcTagsRepo->findNfcTagById($nfc_id);
        $sites = Site::with('company')->where('status', true)->get();
        return view('admin.nfc.edit', compact('nfcTag', 'sites'));
    }

    public function update(Request $request, $nfc_id)
    {
        $nfcTag = $this->nfcTagsRepo->findNfcTagById($nfc_id);

        $request->validate([
            'site_id' => 'required|exists:sites,id',
            'type'    => 'required|string|in:nfc,image,both',
            'uid'     => 'required_if:type,nfc,both|nullable|string|max:255|unique:nfc_tags,uid,' . $nfcTag->id,
            'name'    => 'required|string|max:255',
            'status'  => 'required|boolean',
            'tour_pattern' => 'nullable|string|in:' . implode(',', array_keys(NfcTag::TOUR_PATTERNS)),
        ]);

        $this->nfcTagsRepo->updateNfcTag($request, $nfc_id);

        return redirect()->route('nfc.index')->with('success', 'NFC Tag updated successfully.');
    }

    public function updateAjax(Request $request, $nfc_id)
    {
        $nfcTag = $this->nfcTagsRepo->findNfcTagById($nfc_id);

        $request->validate([
            'site_id' => 'required|exists:sites,id',
            'type'    => 'required|string|in:nfc,image,both',
            'uid'     => 'required_if:type,nfc,both|nullable|string|max:255|unique:nfc_tags,uid,' . $nfcTag->id,
            'name'    => 'required|string|max:255',
            'status'  => 'required|boolean',
            'tour_pattern' => 'nullable|string|in:' . implode(',', array_keys(NfcTag::TOUR_PATTERNS)),
        ]);

        $this->nfcTagsRepo->updateNfcTag($request, $nfc_id);
        $nfcTag->refresh()->load('site.company');

        return response()->json([
            'success' => true,
            'message' => 'NFC Tag updated successfully.',
            'tag'     => $nfcTag,
        ]);
    }

    /** Inline dropdown on the check points table: saves only the tour pattern. */
    public function updateTourPattern(Request $request, $nfc_id)
    {
        $data = $request->validate([
            'tour_pattern' => 'required|string|in:' . implode(',', array_keys(NfcTag::TOUR_PATTERNS)),
        ]);

        $nfcTag = NfcTag::findOrFail($nfc_id);
        $nfcTag->update(['tour_pattern' => $data['tour_pattern']]);

        return response()->json([
            'success' => true,
            'message' => 'Site tour setting saved for "' . $nfcTag->name . '".',
            'tag'     => ['id' => $nfcTag->id, 'tour_pattern' => $nfcTag->tour_pattern],
        ]);
    }

    public function delete($nfc_id)
    {
        $this->nfcTagsRepo->deleteNfcTag($nfc_id);

        return redirect()->route('nfc.index')->with('success', 'NFC Tag deleted successfully.');
    }

    /** Saves the drag & drop order of a site's check points (first id = first position). */
    public function updateOrder(Request $request)
    {
        $data = $request->validate([
            'site_id' => 'required|integer|exists:sites,id',
            'order'   => 'required|array|min:1',
            'order.*' => 'integer',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            foreach (array_values($data['order']) as $index => $id) {
                NfcTag::where('site_id', $data['site_id'])->where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Check point order saved.',
        ]);
    }

    public function deleteAjax($nfc_id)
    {
        $this->nfcTagsRepo->deleteNfcTag($nfc_id);

        return response()->json([
            'success' => true,
            'message' => 'NFC Tag deleted successfully.'
        ]);
    }
}
