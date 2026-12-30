import {
	createInterpolateElement,
	createRoot,
	useEffect,
	useRef,
	useState,
} from '@wordpress/element';
import {
	BaseControl,
	Button,
	CheckboxControl,
	ColorPicker,
	Notice,
	Panel,
	PanelBody,
	SelectControl,
	Spinner,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';
import './admin.scss';

/**
 * Compare settings objects by serialized value.
 *
 * @param {Object|null} left  First settings object.
 * @param {Object|null} right Second settings object.
 * @return {boolean} Whether the settings match.
 */
function settingsMatch(left, right) {
	return JSON.stringify(left) === JSON.stringify(right);
}

/**
 * Scroll the settings page to the top so the save result notice is visible.
 *
 * @return {void}
 */
function scrollToNotice() {
	window.scrollTo({ top: 0, behavior: 'smooth' });
}

/**
 * Old Post Notice settings app.
 *
 * @return {JSX.Element} Settings UI.
 */
function App() {
	const [settings, setSettings] = useState(null);
	const [savedSettings, setSavedSettings] = useState(null);
	const [postTypes, setPostTypes] = useState([]);
	const [hasDisplayFilter, setHasDisplayFilter] = useState(false);
	const [isLoading, setIsLoading] = useState(true);
	const [isSaving, setIsSaving] = useState(false);
	const [notice, setNotice] = useState(null);
	const isDirtyRef = useRef(false);

	const isDirty = Boolean(
		settings && savedSettings && !settingsMatch(settings, savedSettings)
	);

	useEffect(() => {
		apiFetch({ path: '/old-post-notice/v1/settings' })
			.then((response) => {
				setSettings(response.settings);
				setSavedSettings(response.settings);
				setPostTypes(response.postTypes || []);
				setHasDisplayFilter(Boolean(response.hasDisplayFilter));
				setIsLoading(false);
			})
			.catch((error) => {
				setNotice({
					status: 'error',
					message:
						error?.message ||
						__(
							'Failed to load settings. Please reload the page.',
							'old-post-notice'
						),
				});
				setIsLoading(false);
			});
	}, []);

	useEffect(() => {
		isDirtyRef.current = isDirty;
	}, [isDirty]);

	useEffect(() => {
		const handleBeforeUnload = (event) => {
			if (!isDirtyRef.current) {
				return;
			}

			event.preventDefault();
			event.returnValue = '';
		};

		window.addEventListener('beforeunload', handleBeforeUnload);
		return () => {
			window.removeEventListener('beforeunload', handleBeforeUnload);
		};
	}, []);

	const updateField = (key, value) => {
		setSettings((current) => ({
			...current,
			[key]: value,
		}));
		setNotice(null);
	};

	const togglePostType = (postType, isSelected) => {
		setSettings((current) => {
			const selected = new Set(current.post_types || []);

			if (isSelected) {
				selected.add(postType);
			} else {
				selected.delete(postType);
			}

			return {
				...current,
				post_types: Array.from(selected),
			};
		});
		setNotice(null);
	};

	const handleSave = () => {
		if (!settings) {
			return;
		}

		setIsSaving(true);
		setNotice(null);

		apiFetch({
			path: '/old-post-notice/v1/settings',
			method: 'POST',
			data: { settings },
		})
			.then((response) => {
				setSettings(response.settings);
				setSavedSettings(response.settings);
				setPostTypes(response.postTypes || postTypes);
				setHasDisplayFilter(Boolean(response.hasDisplayFilter));
				setNotice({
					status: 'success',
					message:
						response.message ||
						__('Settings saved.', 'old-post-notice'),
				});
				scrollToNotice();
			})
			.catch((error) => {
				setNotice({
					status: 'error',
					message:
						error?.message ||
						__('Failed to save settings.', 'old-post-notice'),
				});
				scrollToNotice();
			})
			.finally(() => {
				setIsSaving(false);
			});
	};

	const handleDiscard = () => {
		if (!savedSettings) {
			return;
		}

		setSettings(savedSettings);
		setNotice(null);
	};

	if (isLoading) {
		return (
			<div className="opn-loading">
				<Spinner />
			</div>
		);
	}

	if (!settings) {
		return notice ? (
			<Notice status={notice.status} isDismissible={false}>
				{notice.message}
			</Notice>
		) : null;
	}

	return (
		<div className="opn-app">
			{notice && (
				<Notice
					status={notice.status}
					isDismissible={true}
					onRemove={() => setNotice(null)}
				>
					{notice.message}
				</Notice>
			)}

			<Panel>
				<PanelBody
					title={__('General', 'old-post-notice')}
					initialOpen={true}
				>
					<ToggleControl
						label={__('Enable', 'old-post-notice')}
						help={__(
							'Toggle the display of the old post notice.',
							'old-post-notice'
						)}
						checked={Boolean(settings.enable)}
						onChange={(value) => updateField('enable', value)}
					/>

					<BaseControl
						id="opn-post-types"
						className="opn-post-types"
						label={__('Post types', 'old-post-notice')}
						help={__(
							'Choose which post types can show the notice. Posts are selected by default.',
							'old-post-notice'
						)}
					>
						{postTypes.map((postType) => (
							<CheckboxControl
								key={postType.value}
								label={postType.label}
								checked={(settings.post_types || []).includes(
									postType.value
								)}
								onChange={(isSelected) =>
									togglePostType(postType.value, isSelected)
								}
							/>
						))}
					</BaseControl>

					{hasDisplayFilter && (
						<Notice status="info" isDismissible={false}>
							{createInterpolateElement(
								__(
									'The <code>old_post_notice_should_display</code> filter hook is currently active through custom code on your site. This means the notice may be hidden on some content that matches these settings.',
									'old-post-notice'
								),
								{ code: <code /> }
							)}
						</Notice>
					)}
				</PanelBody>

				<PanelBody
					title={__('Notice', 'old-post-notice')}
					initialOpen={true}
				>
					<TextareaControl
						label={__('Notice', 'old-post-notice')}
						help={__(
							'Enter the message to display on old content. Use [date] to insert the date and [post_type] to insert the singular post type label (for example, Post or Page).',
							'old-post-notice'
						)}
						value={settings.notice}
						onChange={(value) => updateField('notice', value)}
					/>

					<TextControl
						label={__('Days', 'old-post-notice')}
						help={__(
							'Set the number of days after which a post is considered old and the notice will appear.',
							'old-post-notice'
						)}
						type="number"
						min={1}
						max={36525}
						step={1}
						value={String(settings.days)}
						onChange={(value) => {
							const parsed = Number.parseInt(value, 10);
							updateField(
								'days',
								Number.isNaN(parsed) ? '' : parsed
							);
						}}
					/>

					<SelectControl
						label={__('Date', 'old-post-notice')}
						help={__(
							"Choose whether to base the notice on the post's published or last modified date.",
							'old-post-notice'
						)}
						value={settings.date}
						options={[
							{
								label: __('Published date', 'old-post-notice'),
								value: 'published',
							},
							{
								label: __('Modified date', 'old-post-notice'),
								value: 'modified',
							},
						]}
						onChange={(value) => updateField('date', value)}
					/>

					<SelectControl
						label={__('Position', 'old-post-notice')}
						help={__(
							'Select where the notice should appear within the post.',
							'old-post-notice'
						)}
						value={settings.position}
						options={[
							{
								label: __(
									'Before the content',
									'old-post-notice'
								),
								value: 'before',
							},
							{
								label: __(
									'After the content',
									'old-post-notice'
								),
								value: 'after',
							},
						]}
						onChange={(value) => updateField('position', value)}
					/>
				</PanelBody>

				<PanelBody
					title={__('Appearance', 'old-post-notice')}
					initialOpen={true}
				>
					<SelectControl
						label={__('Styling', 'old-post-notice')}
						help={
							'none' === settings.styling
								? __(
										'None leaves the notice unstyled. Use CSS targeting the .old-post-notice class to style it.',
										'old-post-notice'
									)
								: __(
										'Default applies basic styling using the colors below.',
										'old-post-notice'
									)
						}
						value={settings.styling}
						options={[
							{
								label: __('Default', 'old-post-notice'),
								value: 'default',
							},
							{
								label: __('None', 'old-post-notice'),
								value: 'none',
							},
						]}
						onChange={(value) => updateField('styling', value)}
					/>

					{'default' === settings.styling && (
						<div className="opn-colors">
							<BaseControl
								id="opn-color-background"
								className="opn-color-field"
								label={__(
									'Background color',
									'old-post-notice'
								)}
							>
								<p className="opn-color-field__help">
									{__(
										'Background color of the notice.',
										'old-post-notice'
									)}
								</p>
								<ColorPicker
									color={settings.color_background}
									onChange={(value) =>
										updateField('color_background', value)
									}
									enableAlpha={false}
								/>
							</BaseControl>

							<BaseControl
								id="opn-color-text"
								className="opn-color-field"
								label={__('Text color', 'old-post-notice')}
							>
								<p className="opn-color-field__help">
									{__(
										'Text color of the notice.',
										'old-post-notice'
									)}
								</p>
								<ColorPicker
									color={settings.color_text}
									onChange={(value) =>
										updateField('color_text', value)
									}
									enableAlpha={false}
								/>
							</BaseControl>
						</div>
					)}
				</PanelBody>
			</Panel>

			<div className="opn-actions">
				<Button
					variant="secondary"
					onClick={handleDiscard}
					disabled={!isDirty || isSaving}
				>
					{__('Discard', 'old-post-notice')}
				</Button>
				<Button
					variant="primary"
					onClick={handleSave}
					disabled={!isDirty || isSaving}
					isBusy={isSaving}
				>
					{__('Save', 'old-post-notice')}
				</Button>
			</div>
		</div>
	);
}

document.addEventListener('DOMContentLoaded', () => {
	const rootEl = document.getElementById('old-post-notice-app');

	if (rootEl) {
		createRoot(rootEl).render(<App />);
	}
});
