<div class="et_pb_row abfd_et_pb_row abfd-container-divi">
	<div class="et_pb_column">
		<div class="abfd-container">
			<a href="<?php echo esc_url($final_profile_link); ?>"<?php echo $link_attrs; ?> class="abfd-photograph-link">
				<div class="abfd-photograph" style="background-image: url('<?php echo esc_url($fields['photograph']); ?>');"></div>
		</a>

		<div class="abfd-details">
			<div class="abfd-name">
				<?php if ($final_name_link !== '#') { ?>
					<a href="<?php echo esc_url($final_name_link); ?>"<?php echo $link_attrs; ?>>
						<?php echo esc_html(trim($name_prefix . ' ' . $user->display_name)); ?>
					</a>
				<?php } else { ?>
					<?php echo esc_html(trim($name_prefix . ' ' . $user->display_name)); ?>
				<?php } ?>
			</div>

			<?php if (!empty($user->description)): ?>
				<div class="abfd-biography">
					<?php echo wp_kses_post(wpautop($user->description)); ?>
				</div>
			<?php endif; ?>

			<?php if (!empty($fields['social-networks'])): ?>
				<div class="abfd-social-networks">
					<?php if ($email_icon) { ?>
						<span style="<?php if( self::$is_pro && 'icon' !== $icon_shape ) echo 'background-color: ' . esc_attr($icon_color); ?>"><a href="<?php echo esc_url('mailto:' . $user->user_email); ?>" class="icon"
								style="color:<?php echo esc_attr(self::$is_pro && 'icon' !== $icon_shape ? 'white' : $icon_color); ?>">
								<i class="abfd-social-network-icon fa-solid fa-envelope"></i>
							</a></span>
					<?php } ?>
					<?php if ($website_icon) { ?>
						<span style="<?php if( self::$is_pro && 'icon' !== $icon_shape ) echo 'background-color: ' . esc_attr($icon_color); ?>"><a href="<?php echo esc_url($user->user_url); ?>" class="icon"
								<?php echo $link_attrs; ?>
								style="color:<?php echo esc_attr(self::$is_pro && 'icon' !== $icon_shape ? 'white' : $icon_color); ?>">
								<i class="abfd-social-network-icon fa-solid fa-globe"></i>
							</a></span>
					<?php } ?>

					<?php
					foreach (ABFD::$social_networks as $key => $network) {
						if (!empty($fields['social-networks'][$key])) {
							if ($icon_original) {
								$icon_color = $network[1];
							}
							?><span style="<?php if( self::$is_pro && 'icon' !== $icon_shape ) echo 'background-color: ' . esc_attr($icon_color); ?>"><a style="color:<?php echo esc_attr(self::$is_pro && 'icon' !== $icon_shape ? 'white' : $icon_color); ?>"
									href="<?php echo esc_url($fields['social-networks'][$key]); ?>" class="icon"
									<?php echo $link_attrs; ?>>
										<i class="abfd-social-network-icon fa-<?php echo esc_attr($network[2]); ?> fa-<?php echo esc_attr($key); ?>"></i>
									</a></span>
							<?php
						}
					}
					?>
				</div>
			<?php endif; ?>

			<div class="abdf-author-box-bottom">
				<?php do_action('abfd-author-box-bottom', $user->ID, $link_attrs); ?>
			</div>

		</div>
	</div>
	</div>
</div>
